# Référencement et moteurs de réponse

Pas d'extension : tout est dans `inc/seo.php` du thème.

| Élément | Source |
| --- | --- |
| Description | extrait de l'article ou de la page, description de la catégorie, biographie de l'auteur, sinon une phrase générée |
| Titre de la page | champ « Titre court » de l'article, sinon son titre ; au-delà de 65 caractères, le nom du site est retiré |
| Image de partage | image à la une, sinon `assets/images/share.png` |
| Titre d'une catégorie enfant | « Backend (Astuces) », pour distinguer les homonymes |
| Données structurées | Organization, WebSite, BlogPosting, ProfilePage, BreadcrumbList |
| Plan du site | natif, `/wp-sitemap.xml` |

La recherche et la page 404 n'ont ni description ni lien canonique.

Pas de `llms.txt` : aucun grand moteur n'annonce s'en servir. Ce qui compte pour
les moteurs de réponse est déjà là : HTML complet sans JavaScript, auteur
identifié, dates, titres hiérarchisés, et un `robots.txt` qui n'écarte personne.

Après la mise en ligne : déclarer le site et son plan dans Google Search Console
et Bing Webmaster Tools.
