# Changelog

Toutes les modifications notables de ce projet sont documentées dans ce fichier.

Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), et le
projet adhère au [Semantic Versioning](https://semver.org/lang/fr/).

La version qui fait foi est le champ `version` de `composer.json`. Elle est
affichée en pied de page sur **tous** les environnements, et doit correspondre au
tag Git de la mise en production. `bin/release.sh` tient les trois en phase.

## [Unreleased]

## [2.1.0] - 2026-12-31

### Added
- **Page 500** au style du site (`website/app/php-error.php`), servie aussi quand la
  base de données ne répond plus (`db-error.php`).
- Champ « Titre court » sur les articles et les pages, pour l'onglet et les moteurs
  de recherche.

### Changed
- **Page 404** conforme à la maquette.
- Le nom du site est retiré des titres de page de plus de 65 caractères.
- `composer.json` : `rapkalin/code-cookie` remplace l'ancien nom.

### Fixed
- Contenu (en base) : photo déformée de l'article Predis.

## [2.0.3] - 2026-12-29

### Changed
- **CSP bloquante** pour les visiteurs ; Report-Only sur la page de connexion et
  pour les comptes connectés.

### Fixed
- Légendes d'images illisibles en mode sombre (contraste 2,02).
- Dimensions des images insérées sans identifiant de média.
- Contenu (en base) : liens « ici » et « lien », liens morts, niveaux de titre.

## [2.0.2] - 2026-12-29

### Fixed
- **En-têtes de sécurité** absents des pages en production : IONOS n'applique pas
  `Header` aux réponses de PHP. Ils partent maintenant de `wp-config.php`.

## [2.0.1] - 2026-12-29

### Changed
- **WP-Cron** : `wp-cron.php` refusé depuis un navigateur, lancé par le cron du
  serveur (`readme/deploiement.md`).

## [2.0.0] - 2026-12-28

### Added
- **Modules `rapkalin-mail`, `rapkalin-security` et `rapkalin-cache`**, installés
  par Composer depuis des dépôts privés : envoi des e-mails, connexion masquée
  (`LOGIN_SLUG`) et tentatives limitées, purge du cache de page.
- **En-têtes de sécurité, compression et cache navigateur** dans `.htaccess`, CSP
  en Report-Only, fichiers sensibles refusés.
- **CI et déploiement refaits** (`ci.yml`, `codeql.yml`, `deploy*.yml`) sur le
  modèle d'Optelya ; `readme/deploiement.md` et `readme/cache.md`.

- **Référencement sans extension** (`inc/seo.php`) : meta description, lien
  canonique, balises de partage, données structurées (article, auteur, fil
  d'Ariane). L'extrait d'une page est sa description. Voir `readme/seo.md`.
- Textes alternatifs de 17 images et slogan du site (en base).

### Removed
- **Bandeau « Reçois la fournée »** de l'accueil : le formulaire n'envoyait
  l'adresse nulle part. `components/newsletter.php` reste, à rebrancher avec un
  vrai service.
- **W3 Total Cache**, remplacé par WP Super Cache (`PAGE_CACHE` dans le `.env`,
  à la place de `WP_CACHE`), et le greffon `code-cookie-local-mail.php`, repris
  par `rapkalin-mail`.
- **Ménage des extensions** : jetpack, wp-ulike, google-site-kit, hello-dolly,
  dashboard-widgets-suite, imagemagick-engine, code-syntax-block,
  advanced-accordion-block, et les inactives translatepress-multilingual et
  wordpress-seo. Leurs tables, options et tâches cron sont purgées de la base.
  Perdus : les 24 votes wp-ulike, les boutons de partage et la visionneuse de
  galerie Jetpack, les statistiques Jetpack et Google Analytics (Site Kit).
  Le plan du site passe au natif de WordPress (`/wp-sitemap.xml`).
- **Bandeau de consentement CookieYes** (cookie-law-info) : sans statistiques
  ni intégration tierce, le site ne dépose plus aucun cookie soumis à
  consentement. Restent le choix clair/sombre (posé au clic) et les cookies de
  commentaire (case à cocher native de WordPress).
- **Performance Lab** : ses modules utiles sont dans le cœur (`fetchpriority`)
  ou repris par le thème (WebP). La couleur dominante affichée pendant le
  chargement des images disparaît.

### Changed
- **WordPress 7.2.0** (db_version 64486), PHP épinglé à 8.5.14,
  `composer/installers` 2.4 et `vlucas/phpdotenv` 5.8.1 (failles corrigées),
  svg-support 2.6.5.
- **Extensions et thèmes ne se modifient plus depuis l'admin**
  (`DISALLOW_FILE_MODS`) : tout passe par Composer et Git.
- **PHP 8.5** (depuis 8.3, en passant par 8.4 sans entrée ici) : plancher de
  `composer.json`, `config.platform.php` épinglé à 8.5.12, image Docker,
  workflows. Prérequis des modules `rapkalin-*`. Aucune dépréciation du cœur,
  du thème, d'ACF Pro, d'Akismet ni de svg-support ; seul W3 Total Cache en
  lève, et il a été remplacé depuis.
- **WordPress 6.7.1 → 7.1.4**, base mise à niveau (db_version 61833),
  traductions françaises du cœur et des extensions rafraîchies.
  `composer/installers` 1.12 → 2.3, `vlucas/phpdotenv` 5.8, akismet 5.7.2,
  svg-support 2.6.3.
- **Les tailles intermédiaires des JPEG envoyés sont générées en WebP** par le
  thème (filtre natif `image_editor_output_format`, `inc/images.php`).
- **Métadonnées des médias migrées vers leurs copies WebP** (143 médias,
  538 tailles) : Performance Lab substituait le WebP au rendu, sans lui les
  gabarits servaient les JPEG, trois à sept fois plus lourds. Opération faite
  en base locale, qui part en production ; les fichiers JPEG restent sur le
  disque.
- **Coloration du code reprise par le thème** (Prism 1.30.0, chargé seulement
  sur un contenu qui a un bloc de code), mêmes couleurs qu'avant, police
  JetBrains Mono du thème. L'attribut `lang` invalide des blocs est retiré au
  rendu.
- **Les intégrations YouTube deviennent un lien** « Regarder … sur YouTube » :
  l'iframe déposait des traceurs avant tout clic.

### Fixed
- **Accessibilité** : contrastes des couleurs enregistrées dans les articles,
  ordre des titres dans les listes, indicateur de focus en mode clair, liens
  soulignés, blocs de code atteignables au clavier, sous-menus fermés par Échap,
  animations réduites sur demande, formulaire de commentaire qui débordait sur
  téléphone.
- **Images des articles** : servies en WebP avec dimensions et `srcset`, au lieu
  du JPEG d'origine.
- **Liste publique des comptes** (`/wp-json/wp/v2/users`) et en-tête
  `X-Powered-By` fermés.
- Fil d'Ariane des pages auteur, qui affichait le titre d'un article ; titres de
  page identiques entre catégories et étiquettes homonymes.
- **Menus** : le sous-menu se fermait avant d'être atteint à la souris ; sur
  téléphone, un bouton « Menu » remplace la liste dépliée qui occupait l'écran.
- Couverture affichée deux fois sur 23 articles, colonne vide du pied de page,
  filtres absents de certaines catégories, `/page/N/` de l'accueil redirigé.
- Attributs du bloc info-bulle échappés.
- **Tweets collés dans un article** : le script de Twitter, qui dépose des traceurs
  avant tout clic, n'est plus émis. La citation et son lien restent.
- `scripts/import-db.php` et `scripts/import-prod-db-for-preprod.php`
  désactivaient la première extension active (ACF Pro) quand Jetpack était
  absent de la base.
- **Pagination des listes** : le cœur pose aussi la classe `page-numbers` sur
  la liste, qui prenait le style d'une pastille et empilait les numéros.

Refonte du thème, préparée le 2026-10-09 :

Refonte complète du site autour de l'identité Code Cookie. **Version majeure :
l'ancien thème est supprimé et le contenu de certains articles a été réécrit.**

### Added
- **Thème maison `code-cookie`**, hybride : gabarits PHP classiques, design
  piloté par `theme.json` (v3) qui bride l'éditeur. Transposé du gabarit
  `steamulo-theme` de game-france, à l'échelle d'un blog.
- **Mode clair / sombre** avec bascule dans l'en-tête, sombre par défaut. La
  préférence est posée côté client, donc compatible avec le cache pleine page.
- **Contribution ACF Pro** : page de réglages du thème, accroche et mention de
  crédit du pied de page en Local JSON versionné (`acf-json/`).
- **Les miettes** (fil d'Ariane), **les parfums** (une couleur par sujet,
  attribuée depuis l'enum `Flavour`), **temps de lecture** calculé.
- **Icône de marque** servie par le thème, sans passer par la médiathèque.
- **Versionnement semver**, ce changelog, et `bin/release.sh`.

### Changed
- Palette reprise des couleurs de l'ancien design (`#1E2731`, `#2E3844`,
  `#556068`, fond clair `#F0F1F2`), contrastes recalculés. Le terracotta
  `#D95F3D` est remonté à `#E67D5E` : il tombait à 4,07 sur le fond ardoise.
- Typographie **Baloo 2 / Karla / JetBrains Mono** en remplacement d'Inter,
  Jost et Roboto.
- **Contenus migrés** hors des extensions supprimées : 16 `jetpack/tiled-gallery`
  vers `core/gallery`, 11 `aab/accordion-item` vers `core/details`, sur
  8 articles. Les ancres des accordéons sont conservées.

### Removed
- Thèmes `newsmatic` et `newsmatic-child`, et la dépendance
  `wpackagist-theme/newsmatic`.
- Logo et favicon de l'ancienne marque (`explain-code-to-me`).

### Fixed
- **Galeries cassées** : les images du Forum PHP étaient servies depuis
  `i0/i1/i2.wp.com/explain.code-to.me`, le CDN Photon sur un domaine éteint.
  6 articles concernés, 50 images rien que sur l'un d'eux.
- Couverture de carte : le sélecteur CSS ne correspondait à aucune classe émise,
  les couleurs de parfum n'étaient jamais appliquées.
- Pastilles d'article : la catégorie retenue était un niveau de difficulté
  (« Débutant ») au lieu du sujet (« Backend »).
- Liens : `theme.json` imposait un soulignement partout. Il est retiré, sauf
  dans le corps des articles où la couleur seule ne suffit pas (contraste de
  1,68 avec le texte, seuil WCAG à 3).
- Bascule d'affichage : l'icône était figée sur le cookie croqué, quel que soit
  le mode.

[Unreleased]: https://github.com/Rapkalin/code-cookie/compare/2.1.0...HEAD
[2.1.0]: https://github.com/Rapkalin/code-cookie/compare/2.0.3...2.1.0
[2.0.3]: https://github.com/Rapkalin/code-cookie/compare/2.0.2...2.0.3
[2.0.2]: https://github.com/Rapkalin/code-cookie/compare/2.0.1...2.0.2
[2.0.1]: https://github.com/Rapkalin/code-cookie/compare/2.0.0...2.0.1
[2.0.0]: https://github.com/Rapkalin/code-cookie/compare/1.0.3...2.0.0
