# Clean URLs : guide d'utilisation

Ce guide explique ce que fait le plugin _Clean URLs_ sur les adresses de vos billets et de vos pages.

Ce plugin n'a pas de page d'administration et n'ajoute rien sur le blog. Il agit tout seul. Trois réglages facultatifs permettent de mettre les adresses en minuscules, de choisir comment les accents sont retirés et quels signes sont remplacés.

## Sommaire

* [À quoi sert le plugin](#à-quoi-sert-le-plugin)
* [Utiliser le plugin](#utiliser-le-plugin)
* [Ce qui est nettoyé](#ce-qui-est-nettoyé)
* [Exemples](#exemples)
* [Mettre les adresses en minuscules](#mettre-les-adresses-en-minuscules)
* [Choisir ce qui est nettoyé](#choisir-ce-qui-est-nettoyé)
* [Bon à savoir](#bon-à-savoir)

## À quoi sert le plugin

Que l'adresse d'un billet soit tirée de son titre ou saisie par vous, Dotclear y garde les accents et une bonne partie de la ponctuation. Ce n'est pas joli dans un navigateur.

_Clean URLs_ nettoie cette adresse à chaque enregistrement du billet, à la création comme à la modification : plus d'accents, plus de ponctuation.

## Utiliser le plugin

1. Installez et activez le plugin.
2. Créez un billet. Dans le panneau de droite, ouvrez _URL spécifique_ puis cliquez sur le cadenas pour déverrouiller le champ.
3. Saisissez l'adresse voulue.

![Adresse saisie avec accents et ponctuation](img/url-saisie.png)

4. Enregistrez le billet.

L'adresse est nettoyée à l'enregistrement :

![Adresse nettoyée après l'enregistrement](img/url-nettoyee.png)

Si vous laissez le champ vide, Dotclear fabrique l'adresse à partir du titre, et le plugin la nettoie de la même façon. Par exemple, le titre `Été à Noël : ça, c'est bien !` donne `2026/12/23/Ete-a-Noel-ca-c-est-bien`.

## Ce qui est nettoyé

* **Les lettres accentuées** deviennent leur lettre simple : `é`, `à`, `ç`, `ñ`, `å` donnent `e`, `a`, `c`, `n`, `a`. Les ligatures sont développées : `œ` donne `oe`, `æ` donne `ae`. Le `ß` donne `s` (ou `ss`, voir [Choisir ce qui est nettoyé](#choisir-ce-qui-est-nettoyé)).
* **Ces signes** deviennent un tiret : `,` `!` `.` `?` `;` `:` `@` `$` `«` `»` `°` `*`.
* **Les apostrophes et les guillemets**, droits ou typographiques, deviennent aussi un tiret : `'` `’` `‘` `"` `“` `”` `„`.

Les espaces sont aussi remplacés par un tiret.

Ensuite, les tirets en double sont réduits à un seul, et les tirets au début, à la fin et autour des `/` sont retirés.

Enfin, une adresse trop longue est raccourcie à 240 caractères, coupée entre deux mots quand c'est possible. La place qui reste sert au numéro que Dotclear ajoute si l'adresse est déjà prise (`mon-billet2`) : l'adresse complète ne dépasse jamais la limite de Dotclear (255 caractères).

## Exemples

| Adresse saisie | Adresse enregistrée |
|----------------|---------------------|
| `Été à Noël, ça c'est bien!` | `Ete-a-Noel-ca-c-est-bien` |
| `L'Œuvre.d'Ångström;ß` | `L-OEuvre-d-Angstrom-s` |
| `Ünïcödé.Ñandú?` | `Unicode-Nandu` |
| `L’été “chaud”` | `L-ete-chaud` |

Sans le plugin, la première adresse serait enregistrée avec ses accents et sa ponctuation.

## Mettre les adresses en minuscules

Par défaut, les majuscules restent des majuscules. Vous pouvez demander des adresses tout en minuscules.

### Pour les nouveaux billets

1. Allez dans _Paramètres du blog_.
2. Dépliez _Paramètres des plugins pour ce blog_.
3. Dans le bloc _Clean URLs_, cochez _Convertir en minuscules les URL des nouveaux billets_.
4. Enregistrez.

![Réglages de Clean URLs](img/reglage-minuscules.png)

Ce réglage ne concerne que les billets créés ensuite. Les billets existants ne changent pas, même quand vous les modifiez : leur adresse garde ses majuscules.

### Pour tous les billets existants

Une tâche de maintenance convertit en une fois les adresses de tous les billets du blog.

1. Allez dans _Plugins_ › _Entretien_, onglet _Entretien_.
2. Dans le groupe _Autre_, choisissez _Convertir en minuscules les URL de tous les billets_, puis cliquez sur _Exécuter cette tâche_.
3. Un avertissement indique combien d'adresses vont changer. Rien n'est encore modifié.

![Avertissement avant la conversion](img/tache-minuscules.png)

4. Cliquez sur _Oui, convertir les URL_ pour lancer la conversion, ou sur _Retour_ pour annuler.

**Attention :** les anciennes adresses ne fonctionnent plus après la conversion. Les liens vers vos billets depuis d'autres sites, les moteurs de recherche ou vos propres billets seront cassés. L'opération est irréversible : faites une sauvegarde avant.

Les adresses restent uniques : si deux billets ne diffèrent que par les majuscules (`Mon-Billet` et `mon-billet`), le second reçoit un numéro (`mon-billet2`).

La tâche demande les droits d'administrateur du blog. Si toutes les adresses sont déjà en minuscules, elle le dit et ne change rien.

## Choisir ce qui est nettoyé

Ces réglages sont dans _Paramètres du blog_ › _Paramètres des plugins pour ce blog_, bloc _Clean URLs_. Chaque blog a les siens.

* **Retirer les accents avec la table de Dotclear, plus complète** : la table de Dotclear connaît plus de lettres que celle du plugin, et le `ß` donne `ss` au lieu de `s`. Décoché par défaut.
* **Caractères remplacés par un tiret** : la liste des signes, que vous pouvez modifier. Ajoutez par exemple `—`, `–`, `(` ou `)`. Videz le champ pour retrouver la liste par défaut.

Dans la liste, les lettres, les chiffres, les espaces, les tirets et les `/` sont ignorés. Il est inutile d'y ajouter `&`, `#`, `=`, `+`, `<`, `>` ou `%` : Dotclear les retire toujours des adresses.

Ces réglages s'appliquent aux nouveaux billets, et aux billets existants quand vous les modifiez. **Attention :** si vous ajoutez un signe présent dans l'adresse d'un ancien billet, cette adresse change à la prochaine modification du billet, et les liens vers l'ancienne ne fonctionnent plus.

## Bon à savoir

* Les billets déjà publiés ne sont pas modifiés tant que vous ne les enregistrez pas à nouveau. À la prochaine modification, leur adresse est nettoyée.
* L'adresse nettoyée reste unique : si un autre billet l'utilise déjà, Dotclear la complète comme d'habitude. À la modification, si l'adresse nettoyée est déjà prise par un autre billet, l'adresse saisie est gardée telle quelle.
* Une adresse composée seulement de signes de la liste (par exemple `.,;`) serait vide : l'adresse est alors fabriquée à partir du titre, comme si le champ était vide.
* Les lettres d'autres alphabets (japonais, cyrillique…) ne sont pas converties. Elles restent dans l'adresse.
* Les majuscules restent des majuscules, sauf si vous activez le réglage des [minuscules](#mettre-les-adresses-en-minuscules).
* Les pages (plugin _Pages_) sont traitées comme les billets : leur adresse est nettoyée de la même façon.
* Le plugin ne touche pas aux adresses des catégories.
