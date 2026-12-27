# Cache de page

WP Super Cache garde le HTML de chaque page et le ressert aux visiteurs
**anonymes** sans démarrer WordPress. Il est installé par Composer, toujours
actif, et allumé par **`PAGE_CACHE`** dans le `.env` : `'false'` en local,
`'true'` en préprod et en production. Le module `rapkalin-cache` le vide quand un
réglage, un terme ou un menu change, et ajoute le bouton **Vider le cache**.

Mesuré en local le 27/12/2026 : l'accueil passe de 96 ms à 8 ms.

Jamais mis en cache : un visiteur connecté, une adresse avec paramètres
(recherche), un envoi de formulaire, l'admin et la page de connexion.

Pas de cache applicatif : aucune requête du site n'est assez coûteuse.

## Pièges

1. **`WP_CACHE` reste toujours vrai et le nom `WPCACHEHOME` reste écrit** dans
   `website/wp-config.php` : sinon l'extension y ajoute ses propres `define()`.
2. **Ne jamais désactiver l'extension** : elle vide `website/app/cache/` et écrit
   `$cache_enabled = false` dans un fichier versionné. Pour couper le cache :
   `PAGE_CACHE='false'`.
3. `website/app/wp-cache-config.php` et `advanced-cache.php` sont **versionnés** :
   un réglage se change dans le dépôt, le déploiement écrase celui du serveur.

## Commandes

```
docker compose exec php wp --allow-root rapkalin-cache status
docker compose exec php wp --allow-root rapkalin-cache flush
```

Vérifier un hit : deux `curl -s <url> | grep WP-Super-Cache` doivent donner la
même heure.
