=== Mode Maintenance ===
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

== Installation ==

1. Dans WordPress, ouvrez Extensions → Ajouter une extension → Téléverser une extension.
2. Téléversez le ZIP et activez l’extension.
3. Ouvrez Réglages → Maintenance. Renseignez vos contenus et enregistrez.
4. Cliquez sur « Ouvrir l’aperçu ». Quand la page est prête, cochez « Activer la maintenance » puis enregistrez.

== Fonctionnement ==

Le site public affiche la page de maintenance avec une réponse HTTP 503. Les administrateurs connectés continuent à consulter le site et à utiliser l’administration. La connexion et les API WordPress restent accessibles. La page affiche les icônes des liens renseignés et utilise les polices système proposées, sans chargement de police externe.

Les dates utilisent le fuseau horaire configuré dans Réglages → Général. Une fois la case cochée, le mode s’applique à partir de la date de début incluse (ou immédiatement si le champ est vide) et jusqu’à la date de fin exclue (ou jusqu’à la désactivation manuelle si le champ est vide). La période est vérifiée à chaque requête traitée par WordPress.

Si un cache pleine page ou un CDN peut servir les pages sans passer par WordPress, purgez le cache et désactivez ou contournez la mise en cache des pages publiques pendant la période concernée. Vérifiez le résultat dans une fenêtre privée.
