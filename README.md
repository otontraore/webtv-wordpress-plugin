# Prestacenter WebTV

Extension WordPress permettant de créer une WebTV à partir de playlists ou d'une chaîne YouTube. Elle intègre un lecteur vidéo, une liste de programmes, des catégories, une recherche et une programmation éditoriale.

## Fonctionnalités

- Lecture de playlists YouTube publiques.
- Source par chaîne YouTube avec identifiant, URL ou handle.
- Récupération des vidéos par flux RSS public sans clé API.
- Intégration facultative de YouTube Data API v3 pour la récupération des vidéos d'une chaîne et la détection d'un direct en cours.
- Priorité au direct actif lorsqu'il est détecté avec l'API. En l'absence de direct, lecture de la dernière vidéo publiée.
- Liste affichant trois vidéos par défaut, avec choix de 3, 5, 10, 15 ou 20 vidéos.
- Recherche, filtres par catégorie et programmation éditoriale.
- Lecteur intégré via le domaine YouTube sans cookie lorsque disponible.
- Shortcode `[webtv]`.

## Prérequis

- WordPress 5.8 ou supérieur.
- PHP 7.4 ou supérieur.
- Accès sortant de l'hébergement vers les services YouTube utilisés par la source choisie.

Une clé YouTube Data API v3 n'est pas obligatoire pour les playlists publiques et les flux RSS. Elle est nécessaire pour activer la détection fiable d'un direct en cours et la récupération API étendue en mode chaîne.

## Installation

1. Téléchargez le dépôt.
2. Placez le dossier `prestacenter-webtv` dans `wp-content/plugins/`.
3. Activez **Prestacenter WebTV** dans la page des extensions.
4. Ouvrez le menu **Prestacenter WebTV** pour configurer la source et l'affichage.

## Configuration des playlists

Ajoutez une playlist par ligne au format suivant :

```text
PLAYLIST_ID|Catégorie|Nom affiché
```

Exemple :

```text
PLxxxxxxxxxxxxxxxxxx|Actualités|Journal télévisé
PLyyyyyyyyyyyyyyyyyy|Musique|Concerts
```

Les playlists doivent être publiques et accessibles depuis le serveur WordPress.

## Configuration d'une chaîne

Sélectionnez le mode chaîne et renseignez l'un des formats suivants :

- Identifiant de chaîne commençant par `UC`.
- Handle avec ou sans `@`.
- URL publique de la chaîne.

## Programmation éditoriale

Une émission par ligne au format :

```text
AAAA-MM-JJ HH:MM|PLAYLIST_ID|Titre de l'émission
```

La programmation est un agenda éditorial. Elle n'initie pas automatiquement une diffusion en direct.

## Utilisation

Insérez le shortcode suivant dans une page ou un article :

```text
[webtv]
```

## Notes techniques

Les flux RSS publics YouTube sont limités par YouTube et peuvent ne fournir qu'un nombre restreint de vidéos récentes. La disponibilité des vidéos, des flux et des informations de direct dépend des services YouTube et des paramètres de confidentialité des chaînes.

Le badge **LIVE** n'est affiché que lorsqu'un direct en cours est détecté par YouTube Data API v3. Sans clé API, le badge reste masqué.

## Licence

GPL-2.0-or-later. Voir le fichier `LICENSE`.
