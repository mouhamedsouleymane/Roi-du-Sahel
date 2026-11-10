# Contourner le challenge JavaScript (`aes.js`) d'un hébergement mutualisé

> **Roadmap de diagnostic et de correction**, issu du cas réel DGDP-PIA
> (application Flutter ↔ backend Laravel hébergé chez Byet/InfinityFree).
> Transposable à **n'importe quel couple client / serveur**.

---

## Sommaire

| Phase | Contenu |
|---|---|
| [0](#phase-0--comprendre-le-phénomène) | Comprendre le phénomène (théorie) |
| [1](#phase-1--diagnostiquer-en-5-minutes) | Diagnostiquer en 5 minutes |
| [2](#phase-2--décider-de-la-stratégie) | Décider de la stratégie |
| [3](#phase-3--la-solution-propre--côté-infrastructure) | Solution propre : côté infrastructure |
| [4](#phase-4--le-bypass-embarqué-plan-b) | Bypass embarqué (plan B) |
| [5](#phase-5--industrialiser--tests-résilience-surveillance) | Industrialiser : tests, résilience, surveillance |
| [6](#phase-6--transposer--la-compétence-générique) | Transposer : compétence générique |
| [Annexes](#-checklist-finale) | Checklist, anti-patterns, recettes |

---

## Phase 0 — Comprendre le phénomène

### Ce qui se passe réellement

L'hébergeur gratuit interpose un **pare-feu applicatif** devant **toute requête
dynamique** (PHP, donc votre `index.php` Laravel). Il répond par une page HTML
contenant un mini-programme JavaScript :

```
GET /api/v1/sync/initial   →   200 OK
Content-Type: text/html          ← ⚠️ jamais du JSON
<body><script src="/aes.js"></script>
  var a=toNumbers("f655ba9d..."), b=toNumbers("98344c2e..."), c=toNumbers("59f10c7d...");
  document.cookie = "__test=" + toHex(slowAES.decrypt(c, 2, a, b)) + "; max-age=21600; path=/";
  location.href = ".../api/v1/sync/initial?i=1";
</script></body>
```

Le navigateur exécute le JS → calcule un cookie `__test` → recharge avec `?i=1`
→ le serveur laisse passer.

**Un client HTTP ne lit pas le JavaScript.** Il reçoit donc du HTML, tente un
`jsonDecode` et échoue — d'où « Erreur réseau » alors que le réseau va très bien.

### Les 4 concepts clés à retenir

| Concept | Détail | Conséquence pratique |
|---|---|---|
| **Challenge *dynamique* uniquement** | Les fichiers statiques (`robots.txt`, images) passent sans challenge | Test de discrimination n°1 : statique OK + dynamique bloqué ⇒ c'est l'infra, pas le code |
| **Triplet aléatoire par requête** | `a` / `b` / `c` changent à chaque appel | Interdiction de figer le cookie : il faut **re-résoudre** |
| **`a` = clé, `b` = IV, `c` = chiffré** | `slowAES.decrypt(c, 2, a, b)` : mode **2 = CBC** | En clair : `AES-128-CBC(key=a, iv=b)` **sans padding**, 16 octets → hex = cookie |
| **Cookie `__test`, `max-age=21600`, `path=/`** | Valable 6 h, pour tout le domaine | À **cacher avec expiration** et joindre à chaque requête |

### Pourquoi ce challenge existe

Protection anti-bots / anti-DDoS imposée par les revendeurs iFastNet (Byet,
InfinityFree, etc.) sur les offres gratuites. Elle n'est **pas désactivable**
depuis le panneau client sur la plupart des plans. C'est la raison pour laquelle
**la solution propre n'est pas côté client, mais côté hébergement** (Phase 3).

---

## Phase 1 — Diagnostiquer en 5 minutes

### 1.1 — Toujours regarder le `Content-Type`, jamais le code HTTP

C'est **la** leçon fondamentale : **`200` ne veut pas dire succès**.

```powershell
# PowerShell
$r = Invoke-WebRequest -Uri "https://mon-site.com/api/v1/x" -UseBasicParsing
$r.StatusCode                  # 200
$r.Headers['Content-Type']     # text/html  ← LE signal
$r.Content.Substring(0, 200)
```

```bash
# curl
curl -i -H "Accept: application/json" https://mon-site.com/api/v1/x
```

> 🔎 `text/html` là où vous attendez `application/json` ⇒ arrêtez de déboguer le
> client, **le problème est réseau / infra**.

### 1.2 — Le test de discrimination (statique vs dynamique)

```powershell
foreach ($u in @('https://site/robots.txt', 'https://site/api/v1/x')) {
  $r = Invoke-WebRequest -Uri $u -UseBasicParsing
  "$u → $($r.StatusCode) $(($r.Headers['Content-Type']))"
}
```

* `robots.txt` → `text/plain` ✅
* `/api/v1/x` → `text/html` ❌ ⇒ **challenge hébergeur confirmé**

### 1.3 — Éliminer les fausses pistes (dans cet ordre)

| Hypothèse | Test | Verdict obtenu sur DGDP-PIA |
|---|---|---|
| User-Agent bloqué | Rejouer avec UA « Dart », « curl », « Chrome mobile » | ❌ Aucun UA ne passe |
| Paramètre `?i=1` requis | Ajouter `?i=1` | ❌ Toujours le challenge (sans cookie) |
| Erreur Laravel / 500 | Lire le corps de la réponse | ❌ Le corps est du JS, pas une stacktrace |
| DNS / HTTPS / pare-feu local | Requête statique OK | ❌ Le réseau est bon |
| **Challenge JavaScript** | `aes.js` + `__test` + `toNumbers` | ✅ **Confirmé** |

### 1.4 — Lire le challenge en entier

```powershell
(Invoke-WebRequest -Uri 'https://site/' -UseBasicParsing).Content
```

Vous y trouverez **les 3 chaînes hexadécimales** et la ligne
`slowAES.decrypt(c, 2, a, b)`. C'est votre cahier des charges.

### 1.5 — Prouver la solution **hors de l'application**

Ne codez pas dans l'app avant d'avoir prouvé le cookie avec un outil externe.
Ici, en .NET (AES natif) :

```powershell
$aes = [System.Security.Cryptography.Aes]::Create()
$aes.Mode = 'CBC'; $aes.Padding = 'None'          # ⚠️ AUCUN padding
$aes.Key = (hex2bytes $a); $aes.IV = (hex2bytes $b)
$cookie = bytes2hex $aes.CreateDecryptor().TransformFinalBlock((hex2bytes $c), 0, 16)
# → 9579926df48dc201c3f02234be925761

Invoke-WebRequest -Uri "$url/api/v1/x" -Headers @{ Cookie = "__test=$cookie" } |
  Select-Object StatusCode, @{ n = 'CT'; e = { $_.Headers['Content-Type'] } }
# → 200  application/json   ✅  PREUVE
```

**Découverte utile** : le cookie **seul** suffit. `?i=1` n'est utilisé par le
navigateur que pour *forcer le rechargement* après écriture du cookie.

---

## Phase 2 — Décider de la stratégie

```
Le backend est-il appelé par des clients qui ne peuvent PAS exécuter de JS ?
(mobile, IoT, script, CI…)
        │
        ├── OUI → Le bypass client est-il acceptable durablement ?
        │           │
        │           ├── NON → Changer d'hébergement                → PHASE 3 (recommandé)
        │           └── OUI → Peut-on intercaler un proxy/serveur ? → PHASE 3 bis
        │                       │
        │                       └── NON → Bypass embarqué          → PHASE 4
        │
        └── NON (navigateur) → rien à faire, le navigateur résout seul
```

| Situation | Recommandation | Pourquoi |
|---|---|---|
| Production, budget même minime | **Changer d'hébergement** | Solution pérenne, zéro code |
| Démo / prototype / terrain hors-ligne | Bypass embarqué (Phase 4) | Immédiat, mais fragile |
| Web + mobile + partenaires | **Proxy / middleware** (Phase 3 bis) | Règle le problème **une fois pour tous** |
| Contrainte « gratuit absolu » | Bypass embarqué + veille | Aucune alternative |

---

## Phase 3 — La solution propre : côté infrastructure

### 3.1 — Options concrètes (du plus simple au plus engageant)

| Option | Effort | Notes |
|---|---|---|
| **Mutualisé sans pare-feu JS** (o2switch, Alwaysdata, Hostinger, PlanetHoster…) | ⭐ | Meilleur rapport simplicité / prix. **Tester avant d'acheter** via l'étape 1.1 |
| **Laravel Cloud** (officiel) | ⭐⭐ | Déploiement Laravel natif, scaling, zéro gestion serveur |
| **PaaS** (Render, Railway, Fly.io, Clever Cloud) | ⭐⭐ | `git push` = déploiement ; attention aux disques éphémères (stockage) |
| **VPS** (Hetzner, Scaleway, OVH) + Nginx | ⭐⭐⭐ | Contrôle total, le moins cher à l'échelle |
| **Tunnel Cloudflare** vers un serveur local | ⭐⭐ | Pilote / démo sans exposer d'IP publique |
| **Panneau d'hébergement : désactiver la protection** | ⭐ | Rarement disponible en gratuit. Chercher `Bot Protection`, `Security`, `aes.js`, `ModSecurity` |

> ⚠️ **Piège à connaître** : mettre le domaine derrière **Cloudflare en proxy ne
> supprime pas** le challenge — celui-ci est généré par le serveur d'origine.
> Cloudflare ajoute sa propre couche, il ne retire pas celle du backend.

### 3.2 — Recette de validation (à repasser avant de migrer)

```bash
curl -i https://nouveau-backend/api/v1/sync/initial -H "Accept: application/json"

# ✅ Attendu : HTTP 401 + Content-Type: application/json   (401 = normal, non authentifié)
# ❌ REFUSÉ  : Content-Type: text/html
```

### 3 bis — L'option « proxy » (meilleur compromis technique)

Un petit relais (VPS, Cloudflare Worker, fonction serverless) qui **résout le
challenge une fois** et expose une API propre :

```
[ Mobile / Navigateur ] → https://api.mondomaine.com   (votre relais)
                              │  résout aes.js côté serveur, met __test en cache
                              └──→ https://mon-site.byethost24.com/api/v1/...
```

* **Avantages** : les clients restent **natifs** (aucun contournement à embarquer),
  le cookie est géré en un seul point, totalement réversible.
* **Inconvénient** : un composant de plus à héberger et surveiller.

Un **Cloudflare Worker** y parvient très bien — son API `WebCrypto` supporte l'AES-CBC :

```js
const key = await crypto.subtle.importKey('raw', hexToBuf(a), 'AES-CBC', false, ['decrypt']);
const out = await crypto.subtle.decrypt({ name: 'AES-CBC', iv: hexToBuf(b) }, key, hexToBuf(c));
const cookie = bufToHex(out);
```

---

## Phase 4 — Le bypass embarqué (plan B)

### 4.1 — Les 8 étapes d'implémentation

| # | Étape | Objectif | Validation |
|---|---|---|---|
| 1 | **Détecteur de challenge** | Reconnaître le cas, ne jamais parser du HTML en JSON | Test unitaire avec un faux HTML |
| 2 | **Parseur** | Extraire les 3 hexadécimaux via `toNumbers("...")` | Regex `toNumbers\("([0-9a-f]+)"\)` |
| 3 | **Primitive crypto** | AES-128-CBC, **padding None**, 16 octets → hex | **2 vecteurs** de test (voir 4.3) |
| 4 | **Cache + expiration** | Ne pas sonder à chaque requête (6 h, marge 30 min) | Compteur d'appels réseau |
| 5 | **Persistance** | Survivre au redémarrage de l'app | `SharedPreferences` / `Keychain` |
| 6 | **Point d'injection unique** | Un seul `headers()` utilisé par **tous** les appels HTTP | `grep` : aucun appel hors du helper |
| 7 | **Auto-désactivation** | Si l'hôte ne présente pas de challenge → no-op définitif | Test avec un backend local |
| 8 | **Isolation** | Un fichier, documenté, supprimable en 30 s | Le reste du code ignore son existence |

### 4.2 — Le code de référence (Dart, sans dépendance)

Le fichier `lib/services/bot_guard.dart` de l'application mobile applique
exactement ces 8 étapes. Points remarquables à réutiliser :

```dart
// 1. Détection
static bool isChallengeResponse(http.Response response) =>
    response.headers['content-type']?.contains('text/html') == true &&
    response.body.contains('aes.js');

// 2 & 3. Résolution
final matches = RegExp(r'toNumbers\("([0-9a-f]+)"\)').allMatches(page).toList();
return BotChallenge(_toHex(_aesCbcDecrypt(_fromHex(matches[2].group(1)!),   // c = chiffré
                                  _fromHex(matches[0].group(1)!),            // a = clé
                                  _fromHex(matches[1].group(1)!))));         // b = IV

// 7. No-op si l'hôte est sans challenge
static bool get _isLocalBackend {
  final host = Uri.parse(ApiConfig.baseUrl).host;
  return host == 'localhost' || host == '127.0.0.1' || host == '10.0.2.2';
}
```

**Astuce décisive** : comme `c` fait **un seul bloc de 16 octets**, seul le
*cipher inverse* AES sur un bloc + un XOR avec l'IV sont nécessaires. Pas de
padding, pas de chaînage multi-blocs → implémentation réduite à ~150 lignes et
moitié moins de risques d'erreur.

**Astuce fiabilité** : générez les **tables S par calcul** (inverse multiplicatif
en GF(2⁸) + transformation affine) plutôt que de les recopier. Une faute de frappe
dans une table de 256 valeurs est indétectable à l'œil ; un calcul juste est juste
par construction.

### 4.3 — La règle d'or : **deux vecteurs de test indépendants**

| Vecteur | Source | Ce qu'il prouve |
|---|---|---|
| **Réel** : `a=f655ba9d…`, `b=98344c2e…`, `c=59f10c7d…` → `9579926df48dc201c3f02234be925761` | Capturé sur le serveur, cookie accepté | Votre code parle **la bonne langue** au serveur |
| **Normatif FIPS-197 C.1** : clé `000102…0f`, IV zéro, chiffré `69c4e0d8…` → clair `00112233…eeff` | Standard AES publié | Votre **AES est correct** indépendamment du serveur |

Sans le second, impossible de distinguer « AES faux » de « protocole mal
compris ». C'est ce qui a permis de valider l'implémentation en une seule passe.

### 4.4 — Recettes par langage

```python
# Python (pycryptodome)
from Crypto.Cipher import AES
import re, requests

page = requests.get(url).text
a, b, c = [bytes.fromhex(h) for h in re.findall(r'toNumbers\("([0-9a-f]+)"\)', page)[:3]]
cookie = AES.new(a, AES.MODE_CBC, b).decrypt(c).hex()

requests.get(api, headers={'Cookie': f'__test={cookie}'}).json()
```

```javascript
// Node.js
const crypto = require('crypto');

const [a, b, c] = [...page.matchAll(/toNumbers\("([0-9a-f]+)"\)/g)]
  .map(m => Buffer.from(m[1], 'hex'));

const d = crypto.createDecipheriv('aes-128-cbc', a, b);
d.setAutoPadding(false);                                   // ⚠️ indispensable
const cookie = Buffer.concat([d.update(c), d.final()]).toString('hex');
```

```csharp
// C# / .NET
using var aes = Aes.Create();
aes.Mode = CipherMode.CBC;
aes.Padding = PaddingMode.None;                            // ⚠️ la clé du succès
aes.Key = key;
aes.IV = iv;

var cookie = Convert
    .ToHexString(aes.CreateDecryptor().TransformFinalBlock(ct, 0, ct.Length))
    .ToLowerInvariant();
```

```kotlin
// Android / Kotlin
val cipher = Cipher.getInstance("AES/CBC/NoPadding")       // ⚠️ NoPadding
cipher.init(Cipher.DECRYPT_MODE, SecretKeySpec(key, "AES"), IvParameterSpec(iv))

val cookie = cipher.doFinal(ct).joinToString("") { "%02x".format(it) }
```

> 🎯 **Piège n°1, tous langages confondus : le padding.** La plupart des
> bibliothèques appliquent PKCS#7 par défaut → `Padding is invalid and cannot be
> removed`. Il faut explicitement **NoPadding / None**.

### 4.5 — Intégration côté client : le point unique

```dart
static Future<Map<String, String>> _getHeaders() async {
  final token = await getToken();

  return {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    if (token != null) 'Authorization': 'Bearer $token',
    ...await BotGuard.headers(),          // ← une seule ligne
  };
}
```

**Règle** : 100 % des requêtes doivent passer par ce helper. Vérifiez-le
mécaniquement — chaque occurrence de `http.get(` / `http.post(` doit porter le
helper. Sinon un appel « oublié » échouera de façon intermittente et
inexplicable.

> ℹ️ Pensez aussi au **login** (souvent le seul appel qui n'utilise pas le helper
> standard) : c'est le point d'entrée, il doit franchir le challenge lui aussi.

---

## Phase 5 — Industrialiser : tests, résilience, surveillance

### 5.1 — La pyramide de tests

| Niveau | Contenu | Dépend du réseau ? |
|---|---|---|
| **Unitaire** | Vecteur serveur + vecteur FIPS + HTML sans challenge + HTML incomplet | Non → tourne en CI |
| **Live (manuel)** | Résolution fraîche + `Content-Type` JSON + `jsonDecode` réussi | Oui → hors CI |

Le test live est **le seul** qui prouve la chaîne complète. Écrivez-le, exécutez-le
à chaque modification de l'hôte, puis **supprimez-le** (ou marquez-le `skip` par
défaut) pour ne pas casser la CI en cas de panne du backend.

### 5.2 — Durcissement

| Risque | Parade |
|---|---|
| Cookie expiré en pleine session (6 h) | `headers()` vérifie l'expiration **avant chaque requête** et re-résout |
| IP qui change (4G ↔ Wi-Fi) → cookie invalidé | Détecter la réponse challenge et **re-résoudre + rejouer une fois** |
| L'hébergeur modifie le script | Le détecteur `isChallengeResponse` renvoie faux → l'app repasse en erreur JSON claire. **À surveiller.** |
| Vous changez d'hébergeur | `_hostWithoutChallenge = true` → **no-op automatique**, aucun code à retirer |
| Bypass oublié dans le code | Un seul fichier + un interrupteur ; documentez la date et la raison |

### 5.3 — Journalisation minimale (fortement conseillée)

```dart
if (BotGuard.isChallengeResponse(response)) {
  // Tracez-le : si ça arrive souvent, l'infra doit être corrigée.
  debugPrint('[BotGuard] challenge intercepté sur ${request.url}');
}
```

### 5.4 — Cycle de vie du contournement

| Événement | Action |
|---|---|
| Mise en service | Documenter la date, la raison, l'empreinte du challenge |
| Migration d'hébergeur | Vérifier que le no-op s'active, puis **supprimer le fichier** |
| Panne soudaine de l'API | Vérifier d'abord le `Content-Type` (Phase 1.1) avant de chercher un bug applicatif |
| Mise à jour du SDK mobile | Relancer le test unitaire (les vecteurs ne dépendent pas du réseau) |

---

## Phase 6 — Transposer : la compétence générique

Ce cas fait travailler **5 réflexes transposables à tout projet mobile / backend** :

1. **Réduire au plus petit cas reproducteur** : `robots.txt` vs `/api/v1/x` isole
   la cause en 30 secondes, sans lire une ligne de code applicatif.
2. **Ne jamais faire confiance au code HTTP** : `200 + text/html` est une réponse
   piégeuse classique — également vrai pour les portails captifs Wi-Fi, les
   portails d'hôtel et les pages d'erreur d'opérateur.
3. **Valider une primitive crypto contre un standard** avant de l'accuser ou de
   l'adopter (FIPS-197).
4. **Prouver hors de l'application** avant d'intégrer : un script de 10 lignes a
   validé toute la théorie avant d'écrire du code de production.
5. **Isoler les contournements d'infrastructure** : un fichier, un point
   d'injection, une date, un commentaire expliquant *pourquoi* — pour qu'ils
   soient supprimables le jour où l'infra est corrigée.

### 🧪 Labo d'entraînement (30 min)

1. Créez un compte gratuit chez un hébergeur à pare-feu JS, déployez un
   `api.php` renvoyant `{"ok":true}`.
2. Depuis un script Python ou Node, constatez le `text/html`.
3. Appliquez la Phase 4 (≈10 lignes de Python) et constatez le `application/json`.
4. Refaites-le avec la contrainte « aucune bibliothèque crypto » → vous
   comprendrez l'AES de l'intérieur.

---

## ✅ Checklist finale

À recopier avant toute intervention sur ce type de problème :

```
☐  1. Content-Type comparé (statique vs dynamique)
☐  2. Challenge identifié (aes.js / __test / toNumbers)
☐  3. Fausses pistes écartées (User-Agent, ?i=1, 5xx, DNS)
☐  4. Stratégie choisie (infrastructure / proxy / bypass)
☐  5. Preuve hors application du cookie (script jetable)
☐  6. Implémentation centralisée en UN point
☐  7. 2 vecteurs de test (serveur + normatif) — unitaires, hors réseau
☐  8. Cache + expiration + persistance
☐  9. No-op automatique si l'hôte est sain / local
☐ 10. Test live concluant (200 + application/json + parse OK)
☐ 11. Fichiers temporaires supprimés
☐ 12. Contournement documenté, daté, isolé, supprimable
☐ 13. Décision tracée : « quand je migre d'hébergeur, je supprime X »
```

---

## ⚠️ Anti-patterns à éviter

| Anti-pattern | Pourquoi c'est une erreur |
|---|---|
| Figer le cookie `__test` dans le code | Le triplet est aléatoire : il expirera en 6 h |
| Coder en dur les valeurs du challenge de la session courante | Ne fonctionne que quelques minutes |
| Utiliser PKCS#7 « parce que c'est par défaut » | Produit un cookie invalide → challenge persistant, diagnostic trompeur |
| Disperser la logique dans les services | Un appel oublié = panne intermittente impossible à tracer |
| Remplacer un problème d'infra par du code sans le documenter | Dette invisible ; le prochain développeur ne comprendra pas |
| Tester uniquement contre le backend distant | Tests dépendants d'un tiers gratuit → CI cassée au moindre hoquet |
| Croire que Cloudflare (proxy) supprime le challenge | Le challenge est généré par le serveur d'origine |

---

## 📎 Annexe A — Traçabilité du cas DGDP-PIA

| Élément | Valeur |
|---|---|
| Backend concerné | `https://dgdp-pia.byethost24.com` (Byet / iFastNet, mutualisé gratuit) |
| Pare-feu | `aes.js` → cookie `__test`, `max-age=21600`, `path=/` |
| Client impacté | Application Flutter `dgdp_pia_mobile` (client HTTP natif, sans JS) |
| Symptôme initial | API renvoyant `text/html` au lieu de `application/json` |
| Solution retenue | Bypass embarqué (Phase 4), en attendant une migration d'hébergement |
| Fichiers ajoutés | `lib/services/bot_guard.dart`, `test/bot_guard_test.dart` |
| Fichiers modifiés | `lib/config/api_config.dart`, `lib/services/api_service.dart` |
| Vecteurs de test | Serveur : `f655ba9d…` / `98344c2e…` / `59f10c7d…` → `9579926df48dc201c3f02234be925761` · FIPS-197 C.1 |
| Vérification live | `sync/initial` et `dashboard/stats` → HTTP 200 `application/json` |

### Contexte d'infrastructure découvert

Le backend distant exécute une **révision antérieure** de l'application :

* `referentials` n'expose que 3 clés (`regions`, `water_point_types`, `alert_types`)
  au lieu des ~28 attendues ;
* `/api/v1/agent/assignments` répond **404** ;
* les 11 modules principaux répondent tous en 200 JSON.

L'application mobile **fonctionne** (repli sur ses valeurs par défaut), mais les
types ajoutés via le CRUD web n'atteignent pas le mobile tant que la version
courante du backend n'est pas déployée.

### Contournement temporaire côté SDK Flutter (hors projet)

Le build Android échouait également sur une erreur interne au SDK Flutter 3.44.4 :

```
flutter.groovy: unable to resolve class com.flutter.gradle.BaseApplicationNameHandler
> Task :compileGroovy FAILED
```

**Cause racine** : Gradle 8.14 embarque Kotlin **2.0.21** alors que le plugin du
SDK est compilé avec Kotlin **2.2.20** (avertissement `Unsupported Kotlin plugin
version`). L'enregistrement automatique de la sortie Kotlin dans le classpath de
`compileGroovy` n'a plus lieu.

**Correctif appliqué** (à réappliquer après tout `flutter upgrade` / réinstallation
du SDK) dans `packages/flutter_tools/gradle/build.gradle.kts` :

```kotlin
tasks.named<org.gradle.api.tasks.compile.GroovyCompile>("compileGroovy") {
    dependsOn(tasks.named("compileKotlin"))
    classpath += files(
        tasks.named<org.jetbrains.kotlin.gradle.tasks.KotlinCompile>("compileKotlin")
            .map { it.destinationDirectory },
    )
}
```

**Cause profonde** : le SDK 3.44.4 attend Gradle 9.1.0 / AGP 9.0.1 / Kotlin 2.3.20
(`templateDefaultGradleVersion`, `templateAndroidGradlePluginVersion`,
`templateKotlinGradlePluginVersion` dans `flutter_tools/lib/src/android/gradle_utils.dart`),
alors que le projet est en Gradle 8.14 / AGP 8.11.1 / Kotlin 2.2.20. Aligner ces
versions supprimerait le besoin du correctif.

---

## 💡 Conclusion

> **La meilleure correction reste de changer d'hébergement** — le bypass embarqué
> est une solution d'attente, pas une architecture.
>
> Ce que ce cas enseigne surtout, c'est **comment qualifier un problème
> d'infrastructure en 5 minutes** au lieu de chercher un bug dans le code :
> c'est la compétence réellement transférable à toute autre application mobile
> dont le backend est derrière un challenge JavaScript.
