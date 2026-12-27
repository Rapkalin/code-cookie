# Déploiement

| Événement | Workflow | Cible |
| --- | --- | --- |
| push sur `develop` | `deploy-preprod.yml` | `~/preprod-codecookie` |
| push d'un tag `x.y.z` | `deploy-prod.yml` | `~/prod-codecookie` |

Rien ne part si la CI (`ci.yml`) ou CodeQL échoue. Le tag doit être la version de
`composer.json` et pointer sur un commit de `main`.

```
<remote_path>/
├── shared/       jamais écrasé : .env, .htaccess, .htpasswd, uploads/, cache/, plugins/
├── website/      release, DocumentRoot du domaine
├── composer.json release, le pied de page y lit la version
├── wp-cli.yml    release
└── old_release/  release précédente
```

`shared/.htaccess` est créé au premier déploiement depuis le fichier versionné.
Ensuite c'est lui qui est servi : une divergence est signalée dans le journal, et
se reporte à la main.

## Secrets GitHub

| Nom | Où | Rôle |
| --- | --- | --- |
| `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_KEY`, `DEPLOY_KEY_PASS` | dépôt | connexion SSH |
| `COMPOSER_AUTH` | dépôt | lecture des modules privés `rapkalin-*` |
| `YOJIMO_TOKEN` | **environnement** `preprod` / `production` | veille des dépendances, facultatif |
| `YOJIMO_URL` | variable de dépôt | adresse de Yojimo, facultatif |

Un `YOJIMO_TOKEN` posé au niveau du dépôt ferait écrire la préprod et la
production dans la même fiche.

## `shared/.env`

Partir de `.env.example`. À changer :

- `WP_ENV='production'` (ou `'staging'`), `WP_HOME='https://…'` ;
- `DATABASE_*` : base IONOS ;
- les huit clés et sels, uniques par environnement (https://roots.io/salts.html) ;
- `PAGE_CACHE='true'` ;
- `LOGIN_SLUG` : adresse de connexion secrète, différente par environnement ;
- `SMTP_HOST=''` pour régler l'envoi dans *Réglages → Email*, sinon le bloc
  `SMTP_*` et `MAIL_FROM` complets. **Ne pas laisser `mailpit`** ;
- `DISABLE_WP_CRON='true'`, avec une tâche planifiée IONOS qui appelle
  `https://<domaine>/wordpress-core/wp-cron.php` toutes les 15 minutes.

Retirer les blocs Docker et `PROD_*`, propres au poste de dev.

## Première mise en ligne

⚠️ **Le code d'abord, la base ensuite.** La base de production active encore le
thème `vilva`, qui n'est plus livré : page blanche en 200.

1. IONOS : PHP 8.5 pour le domaine, DocumentRoot sur `prod-codecookie/website`.
2. Remplir `shared/.env`, `shared/uploads/`, et déposer ACF Pro dans
   `shared/plugins/advanced-custom-fields-pro/`.
3. Pousser le tag. Le déploiement finit en rouge tant que la base n'est pas la
   bonne : c'est attendu.
4. Exporter la base locale (commande dans `readme/docker.md`), l'importer chez
   IONOS, puis sur le serveur, depuis `~/prod-codecookie` :

   ```
   export uiwpcli_PHP_FLAVOR=php8.5
   wp search-replace http://localhost:8030 https://codecookie.rapkalin.fr --skip-columns=guid
   ```

5. Relancer le workflow : il doit finir en vert.

## Revenir en arrière

```
cd ~/prod-codecookie
mv website website_ko
cp -a old_release/website website
cp old_release/composer.json composer.json
```

La base n'est pas restaurée : l'exporter avant chaque montée de version du cœur.

## En-têtes de sécurité

Ils sont dans `website/.htaccess`. La CSP est en **Report-Only** : elle signale
dans la console sans bloquer. Elle porte l'empreinte des trois scripts
inline : une mise à jour de WordPress ou d'Akismet, ou une modification de
`inc/scheme.php`, peut obliger à la recalculer (la console donne la nouvelle).
