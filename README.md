# AX Orthotypo

Plugin WordPress professionnel pour corriger automatiquement les règles d'orthotypographie française selon les standards de [La Correction](https://www.lacorrection.fr/post/regles-de-typographie-et-d-orthotypographie).

## Fonctionnalités Professionnelles

### 📝 Abréviations automatiques
- **Titres de personnes** : Docteur → Dr, Professeur → Pr, Maître → Me
- **Civilités** : Monsieur → M., Madame → Mme, Mademoiselle → Mlle, Messieurs → MM.
- **Ordinaux** : Correction automatique de "2ème" en "2e" (norme française)
- **Siècles** : Formatage professionnel avec exposants (21e siècle → 21<sup>e</sup>&nbsp;siècle)

### 🔗 Espaces insécables avancées
- **Ponctuation haute** : Espaces insécables avant `?`, `!`, `:`, `;`
- **Symboles** : Espaces insécables avec `€`, `$`, `£`, `¥`, `%`
- **Guillemets français** : Format correct `«&nbsp;texte&nbsp;»`
- **Nombres** : Séparation des milliers (ex: 2&nbsp;500&nbsp;000)
- **Unités de mesure** : `25&nbsp;°C`, `15&nbsp;km`, `2&nbsp;h&nbsp;30`, `220&nbsp;V`, `2.2&nbsp;kW`
- **Dates** : `1er&nbsp;janvier`, `21e&nbsp;siècle`
- **Abréviations spéciales** : `art.&nbsp;15`, `p.&nbsp;142`, `vol.&nbsp;2`

### 🌍 Italique automatique des mots étrangers
- **Latin** : *a priori*, *de facto*, *sine qua non*, *versus*, etc.
- **Anglais** : *business*, *marketing*, *feedback*, *software*, etc.  
- **Italien** : *al dente*, *maestro*, *solo*, *crescendo*, etc.
- Protection intelligente contre la double correction

### 🛡️ Protection typographique
- **Mots courts** : Protection des articles (`le`, `la`, `un`, `une`), prépositions (`à`, `de`, `avec`), conjonctions (`et`, `ou`)
- **Veuves et orphelins** : Protection modérée des fins de ligne
- **Contenus protégés** : URLs, emails, balises HTML préservées

## Installation

1. Téléchargez le plugin
2. Placez le fichier `ax-orthotypo.php` dans votre dossier de plugins WordPress
3. Activez le plugin depuis l'administration WordPress
4. Configurez les options dans **Réglages > AX Orthotypo**

## Configuration

Le plugin offre plusieurs options configurables :

- **Espaces insécables** : Active/désactive l'ajout automatique d'espaces insécables et abréviations
- **Veuves et orphelins** : Active/désactive la protection contre les veuves et orphelins
- **Italique automatique** : Active/désactive la mise en italique des mots étrangers courants
- **Appliquer aux titres** : Applique les règles aux titres des articles
- **Appliquer aux extraits** : Applique les règles aux extraits
- **Appliquer aux widgets** : Applique les règles aux widgets texte

## Utilisation

Une fois activé et configuré, le plugin fonctionne automatiquement sur :
- Le contenu des articles et pages (`the_content`)
- Les titres (`the_title`)
- Les extraits (`the_excerpt`)
- Les widgets texte (`widget_text`)

Aucune intervention manuelle n'est nécessaire.

## Exemples de corrections

### Avant
```
Le Docteur Martin (2ème visite) étudie le 21eme siècle.
Êtes-vous sûr ? Il fait 25 °C et coûte 2500 €.
« Bonjour » dit-il. A priori, c'est un business plan ad hoc.
```

### Après
```
Le Dr Martin (2e visite) étudie le 21e siècle.
Êtes-vous sûr&nbsp;? Il fait 25&nbsp;°C et coûte 2&nbsp;500&nbsp;€.
«&nbsp;Bonjour&nbsp;» dit-il. A priori, c'est un business plan ad hoc.
```
*Note : Les mots étrangers apparaîtraient en italique et les siècles avec exposants (21<sup>e</sup>&nbsp;siècle) dans le rendu final.*

## Compatibilité

- WordPress 5.0+
- PHP 7.4+
- Compatible avec tous les thèmes
- Compatible avec la plupart des constructeurs de pages

## Support

Pour signaler un bug ou demander une fonctionnalité, créez une issue sur le repository GitHub.

## Licence

GPL v2 or later