# Module Dolibarr — LotsPeremption

Rattrapage M2 MIAGE — Imen Rahmani

Module Dolibarr qui ajoute un onglet **Lots Péremption** sur la fiche d'un entrepôt. Cet onglet liste les lots présents dans l'entrepôt dont la date de péremption est proche d'un délai paramétrable, afin d'identifier les articles à sticker avec une réduction.

## Sujet

> Après avoir activé le module de gestion des lots, produire un écran qui liste les lots dont la date de péremption est proche d'un délai paramétrable. Cet écran doit être câblé sur la fiche emplacement / lieu de stockage et permettra d'identifier les articles à sticker avec une réduction.

## Prérequis

- Docker et Docker Compose
- Un accès au port `8081` (Dolibarr) sur la machine

## Lancement

```bash
docker compose up -d
```

Puis ouvrir http://localhost:8081 et se connecter avec les identifiants définis dans `.env` (par défaut : `admin` / `ChangeMoiAdminTresFort`).

## Activation du module dans Dolibarr

1. **Accueil → Configuration → Modules/Applications**
2. Onglet **Produits** — activer dans cet ordre :
   - **Produits**
   - **Gestion des stocks**
   - **Numéros de Lot/Série** (natif Dolibarr, prérequis du sujet — c'est lui qui alimente `llx_product_batch` et `llx_product_lot`)
3. Sur le même écran, activer **« Lots Péremption »** (le présent module).

## Configuration du délai d'alerte

Le délai de péremption est stocké dans la constante `LOTSPEREMPTION_DELAY_DAYS` (par défaut : 30 jours si non définie).

1. **Accueil → Configuration → Divers**
2. Ajouter (ou modifier) la constante :
   - **Nom** : `LOTSPEREMPTION_DELAY_DAYS`
   - **Valeur** : le nombre de jours souhaité (ex. `30`)

## Utilisation

1. Créer / ouvrir un entrepôt : **Produits/Services → Stocks → Liste des entrepôts**
2. Sur la fiche de l'entrepôt, cliquer sur l'onglet **« Lots Péremption »**
3. La liste affiche les lots présents dans cet entrepôt dont la péremption survient dans les `LOTSPEREMPTION_DELAY_DAYS` prochains jours.

Indicateurs visuels :
- **Ligne rouge + badge « Expiré » + action « À retirer »** : le lot est déjà périmé, il doit sortir des rayons.
- **Ligne orange + badge « X jours » + action « À sticker »** : péremption dans moins de 7 jours, appliquer une étiquette de réduction.
- **Ligne normale** : péremption entre 7 et `LOTSPEREMPTION_DELAY_DAYS` jours, aucune action commerciale immédiate.

## Arborescence

```
.
├── docker-compose.yml
├── .env
├── README.md
└── custom/
    └── lotsperemption/
        ├── core/modules/modLotsPeremption.class.php
        ├── tabs/entrepot_expiry.php
        └── langs/fr_FR/lotsperemption.lang
```

## Détails techniques

- **Câblage de l'onglet** : via `$this->tabs[]` du descripteur de module, sur l'objet Dolibarr de type `stock` (fiche entrepôt).
- **Tables interrogées** : `llx_product_batch` (quantité par lot et par emplacement), `llx_product_stock` (lien entrepôt/produit), `llx_product`, `llx_product_lot`.
- **Traçabilité** : appels à `dol_syslog()` sur les étapes clés (voir Accueil → Admin → Info système → Syslog).
