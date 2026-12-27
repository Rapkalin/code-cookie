![wordpress](https://img.shields.io/badge/wordpress-v7.2.0-0678BE.svg?style=flat-square)
![php](https://img.shields.io/badge/PHP-v8.5-828cb7.svg?style=flat-square)
![composer](https://img.shields.io/badge/composer-v2-126E75.svg?style=flat-square)
![docker](https://img.shields.io/badge/docker-compose-2496ED.svg?style=flat-square)

## ABOUT
An advanced blog Wordpres project about coding by [Noweh](https://github.com/noweh/) and [Rapkalin](https://github.com/Rapkalin/).

## INSTALLATION

Le projet tourne dans Docker. Aucun PHP, Composer, MySQL ni vHost Apache n'est
requis sur la machine.

```
git clone git@github.com:Rapkalin/explain-code.git .
cp .env.example .env
docker compose up -d
```

Front : http://localhost:8030 — admin, base, mails, import d'un dump et pièges
connus : voir **[readme/docker.md](readme/docker.md)**.

## FRONTEND
The theme is `website/app/themes/code-cookie`. `style.css` and `assets/js/prism.js` are compiled **and** versioned: run `npm run build:css` / `npm run build:prism` in the theme and commit the result, the CI refuses a stale file.

## TRANSLATIONS
The explain-code.pot file is the website's base language 
- Download and open the free [poedit](https://poedit.net/) software
- Translation functions to use:
  - __: Translate
  - _e: Translate and displays
  - _n: Translate and displays the plural
  
### ADD A NEW LANGUAGE
If the translation file doesn't exist in the language you want:
- Open the Poedit software
- Create a new file from the _explain-code.pot_ file to retrieve all words to translate
- Name it with the code needed code langage. Example: en_US

### ADD A NEW WORD TO TRANSLATE
If you want to add a new word to translate:
- Open the _explain-code.pot_ file with [poedit](https://poedit.net/)
- Go to the translate (or catalog) menu
- Click on update source code to retrieve all new translations added in the code

## MEANING OF SOME DIRECTORIES AND FILES

### WEBSITE/APP
This directory replace the wordpress-core/wp-content native Wordpress directory. 
This is where you will find all the plugins, themes etc:
- Page cache (WP Super Cache): `cache/`, `advanced-cache.php` and `wp-cache-config.php`, see [readme/cache.md](readme/cache.md)
- Languages: directory that handle the translations of your website. It is created by Wordpress when you configure the default language of your Wordpress website.
- Uploads: contains all the website's media files
- Plugins and themes: where are all the plugins & themes and custom plugins & themes/child-themes

## HOW TO DEPLOY
Pushing `develop` deploys the preprod, pushing a tag equal to the `composer.json` version deploys the production. See [readme/deploiement.md](readme/deploiement.md).
