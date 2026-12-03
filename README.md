# ArtificialInquiries_3.a — Impressions à chaud

Outil numérique pour l'exercice **Ex3a « Rough Impressions »** du vademecum *Artificial Inquiries*.

> Alcaras, G., Ricci, D., Prinetti, T. & de Vries, Z. (2025). *Artificial Inquiries. A vademecum for workers in the age of AI*. Éditions Annexes, médialab Sciences Po. https://hal.science/hal-05327878

## 1. L'exercice

L'Ex3a ouvre l'exercice 3 « Taking Stock » (faire le point), dans le bloc 01 *Qualifying*. Avant de relire son historique de conversations avec une IA (ChatGPT, Claude, Le Chat…), on note **à chaud**, en 5 minutes, ce que l'on croit savoir de son propre usage.

Consignes du vademecum (pages 16-17) :

1. **Mettre un minuteur de 5 minutes** et réfléchir à son usage global, **sans regarder son historique**.
   - Lister les tâches confiées à l'IA avec un **pourcentage approximatif** pour chacune (ex. : un tiers de traduction, le reste en réponses à des mails).
   - Estimer la **fréquence** d'usage : tous les jours, chaque semaine, moins souvent.
   - Estimer la **structure** des conversations : échanges courts (une question, une réponse), conversations longues (plusieurs allers-retours), dialogues étendus (sur plus d'une journée).
2. **Se souvenir de 2 ou 3 conversations marquantes**, les décrire et dire pourquoi elles ont marqué.
3. **Dessiner** puis **écrire** ses impressions dans les deux cadres prévus.

Ces impressions servent ensuite de point de comparaison avec l'historique réel, dans l'Ex3b « Rolling the Dice ».

### Le formulaire papier

| Consignes (page 16) | Formulaire à remplir (page 17) |
|---|---|
| ![Consignes de l'Ex3a, page 16 du vademecum](ex3a_consignes.png) | ![Formulaire papier de l'Ex3a, page 17 du vademecum](ex3a_formulaire.png) |

*Copies d'écran du vademecum* Artificial Inquiries *(CC BY-NC).*

## 2. Ce que fait l'outil

| Consigne du vademecum | Fonction dans l'outil |
|---|---|
| Minuteur de 5 minutes | Compte à rebours avec barre de progression, pause et remise à zéro |
| Tâches et pourcentages | Liste de tâches avec curseurs, total contrôlé (100 %), bouton d'ajustement automatique, graphique en anneau |
| Fréquence d'usage | Boutons à choix unique |
| Structure des conversations | Trois curseurs liés (total toujours 100 %) et barre empilée |
| 2 ou 3 conversations marquantes | Trois fiches : titre, description, ressentis (enthousiasme, frustration, amusement, inquiétude, surprise, doute éthique) |
| Cadre « Sketch your impressions » | Zone de dessin à la souris ou au doigt |
| Cadre « Write down your impressions » | Zone de texte libre |
| Garder une trace | Export en Markdown avec métadonnées (YAML), à copier dans Zotero, Obsidian ou un LLM Wiki |

## 3. Solutions techniques

### Version actuelle : page web autonome

- **Un seul fichier** `impressions-a-chaud.html` : HTML, CSS et JavaScript sans framework ni serveur.
- **Graphiques** en CSS pur (`conic-gradient` pour l'anneau, `flex` pour la barre empilée) : aucune bibliothèque.
- **Dessin** avec l'API `<canvas>` et les *Pointer Events* (souris, stylet et tactile).
- **Sauvegarde** dans le navigateur avec `localStorage` : les réponses ne quittent pas l'ordinateur.
- **Export** en Markdown avec en-tête YAML, copié avec l'API `navigator.clipboard`.
- **Thème clair et sombre** automatique (`prefers-color-scheme`).

Pour l'utiliser : ouvrir `impressions-a-chaud.html` dans un navigateur, ou activer **GitHub Pages** sur le dépôt.

### Évolution prévue : stocker les réponses dans Omeka S

Pour rassembler les réponses de plusieurs participants (travail en cohorte, comme le recommande le vademecum), les données peuvent être enregistrées dans **Omeka S** :

- un **modèle de ressource** (*resource template*) « Ex3a – Impressions » reprenant les classes du diagramme (`diagram_class.md`) ;
- chaque session devient un **contenu** (*item*) Omeka S, lié aux tâches et aux conversations marquantes ;
- l'outil envoie les données via l'**API REST d'Omeka S** (`/api/items`, avec une clé d'API) ;
- le croquis est stocké comme **média** (image PNG) attaché au contenu.

Pile technique pour l'installation locale : **Apache + PHP + MySQL** (voir la [documentation d'installation d'Omeka S](https://omeka.org/s/docs/user-manual/install/)).

## 4. Modèle de données

Voir [`diagram_class.md`](diagram_class.md) (diagramme de classes Mermaid).

## 5. Traduction du modèle dans Omeka S (vocabulaire commun)

L'exercice utilise le **vocabulaire commun** du cours, déjà installé dans la base commune [humanum-p8.fr/omk_artificialinquiries](https://humanum-p8.fr/omk_artificialinquiries/admin) :

- préfixe : `artinq`
- espace de noms : `https://humanum-p8.fr/omk_artificialinquiries/onto/artinq#`

### Correspondance diagramme → vocabulaire commun

| Classe du diagramme | Classe commune |
|---|---|
| `Participant` | `artinq:Participant` |
| `SessionImpressions` | `artinq:Passation` (liée à l'item « Exercice 3.a » de `artinq:Exercice`) |
| `TacheDeleguee` | `artinq:Tache` |
| `ConversationMarquante` | `artinq:ConversationMarquante` |
| `Ressenti` | `artinq:Emotion` (un contenu par émotion, réutilisé) |
| `llmPrincipal` | `artinq:LLM` (un contenu par modèle, réutilisé) |

| Attribut ou relation du diagramme | Propriété commune |
|---|---|
| titres | `dcterms:title` |
| `Participant.metier` | `artinq:profession` |
| Session → Exercice 3.a | `artinq:porteSur` |
| Session → Participant | `artinq:realiseePar` |
| `date` | `artinq:date` |
| `llmPrincipal` | `artinq:utiliseLLM` → `artinq:LLM` |
| `frequence`, `dureeMinuteur` | `artinq:frequence`, `artinq:dureeMinuteur` |
| `StructureConversations` (3 parts) | `artinq:partEchangesCourts`, `artinq:partConversationsLongues`, `artinq:partDialoguesEtendus` |
| Session → TacheDeleguee | `artinq:aPourTache` |
| `TacheDeleguee.pourcentage` | `artinq:pourcentage` (+ `artinq:ordre`) |
| Session → ConversationMarquante | `artinq:aPourConversation` |
| `ConversationMarquante.rang` | `artinq:ordre` |
| `ConversationMarquante.description` | `artinq:pourquoiMarquante` |
| `ConversationMarquante.ressentis` | `artinq:aPourEmotion` → `artinq:Emotion` |
| `Impression.texte` | `artinq:texte` |

Le fichier `artificial_inquiries.ttl` est mon premier vocabulaire personnel : il est **remplacé** par le vocabulaire commun.

### Modèles de ressource

Le dossier [`resource-template/`](resource-template/) contient les modèles de ressource, à importer dans la base commune (Modèles de ressource → Importer) :

| Fichier | Libellé | Classe |
|---|---|---|
| `Ex3a_Passation.json` | Ex3a - Passation | `artinq:Passation` |
| `Ex3a_Tache.json` | Ex3a - Tâche | `artinq:Tache` |
| `Ex3a_Conversation_marquante.json` | Ex3a - Conversation marquante | `artinq:ConversationMarquante` |
| `Ex3a_Participant.json` | Ex3a - Participant | `artinq:Participant` |

Les émotions et les LLM utilisent les modèles communs déjà présents dans la base.

### Base de données

`omk.sql` est l'export de mon installation Omeka S locale (premiers tests).

## 6. Interface de gestion (CRUD) : `response.html`

Page HTML-CSS-JavaScript, sans framework, qui gère les réponses de l'exercice directement dans Omeka S.

En ligne (GitHub Pages) : **https://leiticia44.github.io/ArtificialInquiries_3.a/response.html**

### Ce que fait la page

| Action | Ce que fait l'interface | Appel à l'API Omeka S |
|---|---|---|
| **Create** | Nouvelle passation avec participant, LLM, tâches (total 100 %), structure des conversations (total 100 %), 2 ou 3 conversations marquantes (avec émotions) et impressions | `POST /api/items` (un contenu par tâche, par conversation, puis la passation qui les relie) |
| **Read** | Liste des passations de l'exercice 3.a, puis détail | `GET /api/items?resource_template_id=…` et `GET /api/items/{id}` |
| **Update** | Modification d'une passation et de ses tâches et conversations | `PUT /api/items/{id}` (les tâches et conversations retirées sont supprimées) |
| **Delete** | Suppression d'une passation, de ses tâches et de ses conversations (participant, LLM et émotions gardés) | `DELETE /api/items/{id}` |

Par défaut, la page se connecte à la **base commune** via le relais (`https://leiticia44.alwaysdata.net/proxy.php`) ; on peut aussi choisir l'Omeka local (`http://localhost/omekas/api`). Au démarrage, elle lit les identifiants du vocabulaire commun `artinq` et les modèles « Ex3a - … » (`/api/resource_classes`, `/api/properties`, `/api/resource_templates`) : aucun numéro n'est écrit en dur.

### Authentification

Les quatre modes de connexion fonctionnent. Pour Google, GitHub et CAS, l'identité est vérifiée **côté serveur** par le relais (alwaysdata), qui écrit ensuite dans la base commune avec une clé API gardée sur le serveur : aucune clé à copier pour l'utilisateur.

| Méthode | Comment ça marche | Fichiers |
|---|---|---|
| **Locale (clé API Omeka S)** | `key_identity` + `key_credential` de son compte sur la base commune (Users → Edit → API keys) | `response.html` |
| **Google** | Google Identity Services ; le jeton Google est vérifié par le relais (`oauth2.googleapis.com/tokeninfo` : audience, émetteur, e-mail vérifié, expiration) | `proxy.php` |
| **GitHub** | OAuth GitHub : le relais échange le code contre un jeton avec le secret client (gardé sur le serveur) et lit le login (`api.github.com/user`) | `github.php` |
| **CAS Paris 8** | redirection vers `cas.univ-paris8.fr/cas/login`, puis validation du ticket par le relais (`serviceValidate`) | `cas.php` |

Après une connexion GitHub ou CAS, le relais renvoie un jeton signé (HMAC, valable 8 h) que la page joint à ses requêtes (`auth.php`).
Les secrets (clé API, secret GitHub) sont dans `config.php`, **uniquement sur le serveur** ; le dépôt contient le modèle `config.exemple.php`.
Règles de confidentialité (exigées par Google) : [`confidentialite.html`](confidentialite.html).

### Accès à la base commune : le relais `proxy.php`

Le serveur de la base commune n'envoie pas l'en-tête `Access-Control-Allow-Origin` : un navigateur refuse donc qu'une page github.io l'appelle directement (CORS). La page passe par un **relais PHP** hébergé gratuitement sur alwaysdata :

- adresse : `https://leiticia44.alwaysdata.net/proxy.php` (adresse par défaut de la page) ;
- `proxy.php?path=items&per_page=1&key_identity=…&key_credential=…` est transmis à `https://humanum-p8.fr/omk_artificialinquiries/api/items?...` ;
- le relais renvoie la réponse d'Omeka S avec les en-têtes CORS ;
- seules les routes de l'API sont acceptées (`items`, `items/12`, `resource_classes`…) ;
- le code est dans [`proxy.php`](proxy.php).

Chacun se connecte avec **sa propre clé API** de la base commune (Users → son compte → Edit → API keys).

### Autoriser la page à appeler un Omeka local (CORS)

Pour la base commune, c'est le serveur du cours qui autorise les pages GitHub. Pour un Omeka **local**, ajouter ces lignes dans `omekas/index.php`, juste après `use Laminas\View\Model\ViewModel;` :

```php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Private-Network: true');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
```

Dans Chrome, il faut aussi autoriser « Accès au réseau local » pour la page github.io (Paramètres du site).

## 7. Enquête, exercices liés et langues

### Gérer l'enquête

À la connexion (clé API, Google, GitHub ou CAS), la page :

1. **récupère ou crée le participant** (`artinq:Participant`) à partir des paramètres de connexion : `foaf:account` (identifiant du compte) et `foaf:accountServiceHomepage` (`GitHub`, `Google`, `CAS Paris 8` ou `Omeka S`), plus `artinq:pseudo` et `artinq:dateInscription` ;
2. propose de **choisir une enquête** (`artinq:Enquete`) de ce participant, ou d'en **créer une** (« Enquête faite par … le jj-mm-aaaa », `artinq:hasParticipant`, `artinq:date`, `dcterms:creator`) ; une enquête peut aussi être transmise par un autre exercice avec `?enquete=ID` ;
3. **affiche les exercices** (`artinq:Exercice`) : ✓ fait si un contenu de l'enquête (`dcterms:isPartOf`) porte sur l'exercice (`artinq:porteSur`), sinon « à faire », avec un lien vers chaque exercice (`artinq:aPourExemple`) qui transmet `?enquete=…&participant=…&lang=…`.

Chaque passation enregistrée est rattachée à l'enquête en cours (`dcterms:isPartOf`) et au participant (`artinq:realiseePar`).

### Exercices liés

L'exercice 3.a est relié (`dcterms:relation`) à :

- **3.b « Rolling the Dice »** : il compare ces impressions avec le vrai historique ;
- **1 « Draw It Like You See It »** et **10.a « Room for Improvement »**, qui ont déjà créé une relation vers le 3.a.

### Langues

L'interface est disponible en **anglais** (termes du vademecum : *Rough Impressions*, *short exchanges*, *longer conversations*, *extended dialogue*…), en **français** (ma traduction), en **espagnol** et en **arabe** (affichage de droite à gauche). Choix en haut à droite, ou `?lang=en|fr|es|ar`. Les titres des exercices sont affichés dans la langue choisie quand ils ont un `artinq:titre` avec une langue.

## 8. Améliorations (ergonomie et droits)

| Demande | Ce que fait la page |
|---|---|
| **Autocomplétion + création automatique** | Les champs *LLM principal*, *tâche* et *autre émotion* proposent les valeurs des **listes communes à tous les exercices** : classes `artinq:LLM`, `artinq:CategorieTache` et `artinq:Emotion`, sans filtre de modèle. Avant d'enregistrer, la liste est relue ; la valeur est comparée sans tenir compte de la casse ni des accents (« claude » = « Claude », « fierte » = « Fierté »). Si elle n'existe pas, le contenu est créé dans la liste commune. Chaque tâche est reliée à sa catégorie (`artinq:aPourCategorie`). La *profession* propose les professions déjà saisies. |
| **Fenêtre d'information pour les traitements longs** | Connexion, enregistrement, suppression et création d'enquête affichent une fenêtre d'attente avec l'étape en cours (« Étape 2 / 4 : lecture du vocabulaire commun »). |
| **Exercice en cours** | Affiché en haut de la page (« Exercice en cours : 3.a — Impressions à chaud · Bloc 01 · vademecum p. 16-17 »), traduit selon la langue ; dans la liste de l'enquête, l'exercice est marqué « cet exercice ». |
| **Liens vers la documentation** | En haut de la page : README, vademecum (HAL), vocabulaire commun `artinq`, documentation de l'API Omeka S, page des évaluations. |
| **Ordre des exercices** | Tri par numéro puis par lettre (`artinq:numero` ou titre) : 1, 2.a, 2.b, 3.a, 3.b … 10.a, 11, 12, 13 (et non 13 avant 2.a comme dans un tri alphabétique). |
| **Modifier / supprimer : uniquement le participant** | Chaque contenu enregistré garde son créateur (`dcterms:creator`, par ex. `cas:latmane`). La page n'affiche *Modifier* et *Supprimer* que pour ses propres passations ; les autres s'ouvrent en lecture seule. **Le relais le vérifie aussi côté serveur** : pour Google, GitHub et CAS, `proxy.php` refuse `PUT`, `PATCH` et `DELETE` si le créateur n'est pas la personne connectée, et écrit lui-même le créateur vérifié à chaque enregistrement (impossible de le falsifier). Avec une clé API, ce sont les droits d'Omeka S qui s'appliquent. |
| **Dictée orale** | Un bouton 🎤 dans les champs de texte libre (« Mes impressions », « Ce qui s'est passé ») utilise la reconnaissance vocale du navigateur (Web Speech API, Chrome ou Edge), dans la langue choisie. |
| **Vérification du participant** | À la connexion, le participant est recherché par `foaf:account` + `foaf:accountServiceHomepage` (avec un second essai sur toute la liste si le filtre ne répond pas). S'il y a des doublons, le plus ancien est gardé ; s'il n'existe pas, il est créé **puis relu** pour confirmer son identifiant. Un participant transmis par un autre exercice (`?participant=`) qui ne correspond pas au compte connecté est ignoré. |

## 9. Structure du dépôt

```
ArtificialInquiries_3.a/
├── README.md                  ← ce fichier
├── diagram_class.md           ← diagramme de classes (Mermaid)
├── impressions-a-chaud.html   ← l'outil
├── response.html              ← interface CRUD connectée à Omeka S
├── proxy.php                  ← relais PHP vers la base commune (CORS, Google)
├── auth.php, github.php, cas.php ← connexions GitHub et CAS (via le relais)
├── config.exemple.php         ← modèle de configuration du serveur (sans secrets)
├── confidentialite.html       ← règles de confidentialité
├── ex3a_consignes.png         ← consignes papier (p. 16)
├── ex3a_formulaire.png        ← formulaire papier (p. 17)
├── artificial_inquiries.ttl   ← premier vocabulaire (remplacé par le vocabulaire commun)
├── resource-template/         ← modèles de ressource Ex3a (vocabulaire commun, JSON)
└── omk.sql                    ← export de la base Omeka S
```

## Licence

Le vademecum *Artificial Inquiries* est publié sous licence CC BY-NC.
