# RECS Production — version du 16 octobre 2026

Site statique pour l’hébergement OVHcloud existant. Aucun serveur Node, module WordPress, base de données, formulaire ou service payant n’est nécessaire.

## Fichiers

- `index.html` : accueil, projets en cours, tournée, créations et archives groupées.
- `laurent-baffie.html` : page consacrée à Laurent Baffie, 10 fiches de répertoire passé, spectacle actuel, Coloscopie et publications.
- `chris-esquerre.html` : page consacrée à Chris Esquerre, deux précédents spectacles et nouveau projet sans titre.
- `repertoire.json` : données des 14 fiches historiques, avec sources de vérification.
- `style.css` : mise en page responsive, menu mobile, focus clavier et mouvements réduits.
- `app.js` : menu, calendrier et filtres des archives.
- `content.js` : dates et liens officiels, relevés au 16 octobre 2026.
- `tournee.json` : copie éditable des données pour la maintenance ; après modification, régénérer `content.js`.
- `assets/` : logo vectoriel, favicon et visuels locaux.
- `mentions-legales.html`, `robots.txt`, `sitemap.xml`, `.htaccess`.

## Déploiement OVHcloud

1. Copier les fichiers du site (sauf ce document) à la racine d’un nouveau dossier, par exemple `recs-2026`, sur l’hébergement existant. Le dossier ne doit pas être une sous-arborescence accidentelle du ZIP.
2. Pour Git : déposer ces mêmes fichiers à la racine d’un dépôt, utiliser un dossier d’installation vide, puis appliquer le déploiement natif OVHcloud. Ne pas diriger un dépôt incomplet vers le domaine public.
3. Contrôler la page, les images, les filtres, le menu mobile, les e-mails et les liens de billetterie avant la bascule.
4. Rattacher les entrées web `recsprod.com` et `www.recsprod.com` au nouveau dossier. Vérifier la destination DNS actuelle et le certificat SSL avant de modifier une entrée web. Ne pas déplacer le domaine vers un autre hébergeur.
5. Conserver les entrées MX, SPF, DKIM, DMARC et les boîtes e-mail existantes. Aucun changement du service mail n’est requis.
6. Vérifier HTTP, HTTPS, domaine nu et www. Choisir la redirection canonique seulement après avoir confirmé l’état réel du certificat et des domaines. Le site n’impose volontairement aucune redirection non vérifiée.

La sauvegarde de l’ancien site a été explicitement abandonnée par Roman. Aucune sauvegarde ni suppression distante n’a été effectuée dans ce travail. Aucune publication effective n’est attestée par ce dossier.

## Vérification éditoriale

Les contacts sont exclusivement contact@recsprod.com, eric@recsprod.com et roman@recsprod.com. Instagram : @romanalexander75. Aucun numéro de téléphone.

Chris Esquerre : nouveau spectacle sans titre ni date annoncée ; ne pas confondre ce projet avec les archives du premier spectacle et de Sur rendez-vous.

Le répertoire a été élargi à la demande de Roman : Sexe, magouilles et culture générale ; Toc Toc ; Un point c’est tout ! ; Laurent Baffie est un sale gosse ; Les Bonobos ; Sans filtre ; Jacques Daniel ; La très jolie trilogie (avec les trois titres des pièces en un acte) ; Laurent Baffie se pose des questions ; Soupe Miso. Le spectacle actuel Oh, putain Laurent ! reste dans les projets à l’affiche. Pour Chris Esquerre : premier spectacle, également connu comme Muté, puis Sur rendez-vous, et nouveau projet sans titre. Deux autres productions historiques sont conservées : Karine Dubernet et La Sœur du Grec. Les deux artistes possèdent leurs propres pages, leurs archives sont séparées et les œuvres sans crédit RECS établi sont indiquées comme répertoire de l’artiste. La consultation intégrale de l’ancien domaine n’a pas abouti. L’exhaustivité historique de toutes les productions reste donc à confirmer à partir du catalogue RECS ; ne pas présenter cette liste comme un inventaire historique certifié exhaustif.

Les informations légales de RECS (capital, siège, RCS) ont été recoupées entre Pappers et les annonces légales reprises par Le Figaro. Les registres officiels n’étaient pas accessibles lors de la vérification. Confirmer leur actualité avec les documents de l’entreprise avant publication définitive.

Les visuels promotionnels proviennent des canaux des artistes, du théâtre, des partenaires ou de l’éditeur ; leur réutilisation dans le périmètre du producteur doit rester couverte par les droits détenus par RECS. Le logo SVG RECS a été créé pour cette refonte.

## Maintenance

Les dates passées sont masquées automatiquement selon le jour courant à Paris. Le calendrier est un relevé statique : les ajouts, annulations ou reports doivent être répercutés dans content.js. Le Linktree officiel reste proposé comme source d’actualité. Les dates sans billetterie individuelle renvoient au Linktree, avec un libellé explicite.

Aucune police distante, aucun suivi publicitaire, aucune vidéo intégrée et aucune dépendance JavaScript externe. Les visiteurs choisissent d’ouvrir les services tiers.

## Contrôles effectués

Syntaxe JavaScript, ancres et fichiers locaux, unicité des identifiants HTML, présence des textes alternatifs, absence de liens téléphoniques, SVG et sitemap, tri et absence de doublons des 47 dates ; simulation des filtres, de la pagination et de la recherche sans accents. Logo vectoriel rendu et inspecté. Le contrôle visuel dans un navigateur aux largeurs mobile et desktop reste à effectuer avant publication : l’outil de prévisualisation pris en charge n’était pas disponible.

## Mise à jour automatique de Coloscopie — 2 décembre 2026

Les deux pages utilisent `coloscopie.js` et une même source de données. `coloscopie.php` consulte côté serveur le flux RSS de la chaîne YouTube officielle de Laurent Baffie (titres « Coloscopie avec… », tri par date de publication, exclusion des extraits explicitement identifiés), puis le Linktree officiel si le flux est indisponible ou ne fournit pas d'épisode utilisable. Le flux RSS ne contient pas la durée : le filtre de titre est une convention éditoriale, pas une vérification de durée. Un cache de 15 minutes évite les requêtes répétées ; la dernière donnée connue et `coloscopie.json` (Camille Combal, 25 novembre 2026) servent de secours. Le lien et la miniature sont dérivés du même identifiant vidéo. Les miniatures sont servies via RECS, sans requête directe du navigateur vers YouTube. Si la miniature est indisponible, le visuel générique de Laurent Baffie reste affiché.

Déployer les deux HTML, `coloscopie.js`, `coloscopie.json` et `coloscopie.php` ensemble. Le site reste utilisable en statique, mais l'actualisation automatique et la miniature nécessitent PHP (8.x recommandé), SimpleXML ou DOM, un accès HTTPS sortant (cURL ou streams) et un répertoire temporaire accessible en écriture. Aucun jeton API ni service payant. Après déploiement, vérifier que `/coloscopie.php` renvoie un JSON valide, que `/coloscopie.php?image=IDENTIFIANT` renvoie une image JPEG, puis tester les deux pages. Si PHP est désactivé, le JSON de secours est utilisé sans prétendre être le dernier épisode. La mise en ligne effective et l'accès réseau OVH sont à vérifier sur l'hébergement.
