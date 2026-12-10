=== Prestacenter WebTV ===
Contributors: prestacenter
Tags: youtube, playlist, webtv, video, shortcode
Requires at least: 5.8
Requires PHP: 7.4
Stable tag: 2.5.3
License: GPLv2 or later

Créez une WebTV à partir de playlists ou d'une chaîne YouTube avec lecteur intégré, catégories, recherche et programmation éditoriale.

== Installation ==
1. Téléversez le dossier prestacenter-webtv dans le répertoire wp-content/plugins/ ou installez l'archive ZIP depuis l'administration WordPress.
2. Activez Prestacenter WebTV.
3. Ouvrez le menu Prestacenter WebTV pour configurer la source et l'affichage.

== Playlists ==
Ajoutez une playlist par ligne au format :
PLAYLIST_ID|Catégorie|Nom affiché

Les playlists doivent être publiques et accessibles depuis le serveur WordPress.

== Chaîne YouTube ==
Le mode chaîne accepte un identifiant UC, un handle avec ou sans @, ou une URL publique de chaîne.

== Clé API ==
Une clé YouTube Data API v3 est facultative pour les flux RSS et les playlists publiques. Elle est nécessaire pour activer la détection d'un direct en cours et la récupération API étendue en mode chaîne. Restreignez la clé à YouTube Data API v3 et, si possible, aux adresses IP sortantes de votre hébergement. Les résultats API sont mis en cache pendant 10 minutes et la détection des directs pendant 30 minutes afin de limiter la consommation du quota. Les échecs de résolution et de récupération sont également temporairement mis en cache pour éviter les requêtes répétées.

== Direct ==
Lorsqu'un direct en cours est détecté par l'API, il est prioritaire dans le lecteur et le badge LIVE est affiché. En l'absence de direct détecté, la dernière vidéo publiée est utilisée et le badge LIVE est masqué.

== Nombre de vidéos ==
La liste affiche trois vidéos par défaut. Le visiteur peut choisir 3, 5, 10, 15 ou 20 vidéos. La zone de liste conserve une hauteur permettant de voir environ trois éléments à la fois.

== Programmation ==
Une émission par ligne au format :
AAAA-MM-JJ HH:MM|PLAYLIST_ID|Titre de l'émission

La programmation est un agenda éditorial et ne démarre pas automatiquement une diffusion.

== Shortcode ==
[webtv]

== Limites ==
Les flux RSS YouTube sont limités par les services YouTube. Le nombre de vidéos récupérables dépend de la source et de sa disponibilité.
