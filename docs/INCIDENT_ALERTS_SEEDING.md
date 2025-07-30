# 📊 Guide des Alertes d'Incidents - Données de Test

## Vue d'ensemble

Ce document explique comment utiliser le système de données de test (seeder) pour les alertes d'incidents dans l'application LogiX Laravel.

## 🌱 Seeder des Alertes d'Incidents

### Utilisation du Seeder

```bash
# Exécuter le seeder pour créer des données de test
php artisan db:seed --class=IncidentAlertSeeder

# Nettoyer toutes les alertes existantes (avec confirmation)
php artisan incident-alerts:clear

# Nettoyer sans confirmation (utilisez avec précaution)
php artisan incident-alerts:clear --force
```

### Données générées

Le seeder `IncidentAlertSeeder` créé des données réalistes pour les 30 derniers jours :

**📈 Catégories d'Alertes :**
- **Limite de vitesse** (40% de probabilité) - Dépassements de vitesse
- **Zone de travail** (25% de probabilité) - Sorties de zone de travail 
- **Zone de stationnement** (15% de probabilité) - Sorties de zone de stationnement
- **Activité après heures** (10% de probabilité) - Travail après les heures
- **Début en retard** (8% de probabilité) - Retards au démarrage
- **Conducteur absent** (2% de probabilité) - Absences non justifiées

**🎯 Caractéristiques des données :**
- Utilise les conducteurs, véhicules et comptes d'entreprise existants
- Génère entre 1-3 alertes par jour et par catégorie
- Intensité variable par conducteur (facteur 1-5)
- Détails réalistes pour chaque type d'alerte

### Structure des Données

```php
// Exemple d'alerte de vitesse
{
    "driver_id": "66ab8a90e3a4f73773665878",
    "vehicle_id": "66ab88283cbaa10c443b83bf", 
    "company_account_id": "66ab88233cbaa10c443b81e3",
    "alert_category": "speed_limit",
    "alert_count": 2,
    "alert_date": "2025-07-15",
    "alert_details": {
        "speed_detected": "85 km/h",
        "speed_limit": "50 km/h",
        "location": "Zone de travail #3",
        "alert_count": 2,
        "generated_by": "seeder"
    }
}
```

## 📊 Visualisation dans l'Interface

### Table "Résumé des Alertes"

Une fois les données seedées, vous pouvez voir le tableau **"Résumé des alertes"** dans :

**Navigation :** `Rapports > Rapports Avancés > Performance des Conducteurs`

**Caractéristiques de la table :**
- 📋 Affichage par conducteur avec somme des alertes par catégorie
- 🎨 Badges colorés par type d'alerte :
  - 🔴 Vitesse (rouge)
  - 🟠 Zone de travail (orange) 
  - 🟡 Zone de stationnement (jaune)
  - 🟣 Après heures (violet)
  - 🔵 Retards (bleu)
  - ⚫ Absences (gris)
- 📄 Pagination indépendante (10 éléments par page)
- 🎯 Total avec indicateur de sévérité :
  - 🟢 0-5 alertes (faible)
  - 🟡 6-10 alertes (moyen)
  - 🔴 11+ alertes (élevé)

### Intégration avec le Rapport de Performance

Les alertes d'incidents sont également intégrées dans le calcul du **score de performance des conducteurs** :

- Seuils de tolérance configurables par type d'alerte
- Seules les alertes dépassant le seuil affectent le score
- Impact sur le score de sécurité et score global

## 🔧 Commandes Utiles

```bash
# Vérifier le nombre total d'alertes
php artisan tinker --execute="echo App\Models\IncidentAlert::count();"

# Voir les alertes par catégorie  
php artisan tinker --execute="
foreach(App\Models\IncidentAlert::getAlertCategories() as \$cat => \$label) {
    \$count = App\Models\IncidentAlert::where('alert_category', \$cat)->sum('alert_count');
    echo \"\$label: \$count alertes\n\";
}"

# Top 5 des conducteurs avec le plus d'alertes
php artisan tinker --execute="
App\Models\IncidentAlert::selectRaw('driver_id, SUM(alert_count) as total')
->with('driver')->groupBy('driver_id')->orderByDesc('total')->take(5)->get()
->each(function(\$a) { echo \$a->driver->full_name . ': ' . \$a->total . \"\n\"; });"
```

## 🎮 Scénarios de Test

### Test 1 : Conducteur avec beaucoup d'alertes
```bash
# Le seeder crée des conducteurs avec intensité 4-5 
# qui ont 15-25+ alertes sur 30 jours
```

### Test 2 : Conducteur modéré  
```bash
# Conducteurs avec intensité 2-3
# qui ont 5-15 alertes sur 30 jours
```

### Test 3 : Conducteur exemplaire
```bash
# Conducteurs avec intensité 1
# qui ont 0-5 alertes sur 30 jours  
```

## 📈 Performance

**Optimisations incluses :**
- Index sur `(company_account_id, alert_date)`
- Index sur `(driver_id, alert_date)`  
- Index sur `(alert_category, alert_date)`
- Index composite `(driver_id, alert_category, alert_date)`

**Recommandations :**
- Le seeder utilise des requêtes optimisées avec `firstOrCreate()`
- Pagination pour éviter les surcharges mémoire
- Eager loading des relations driver/vehicle

## 🔄 Régénération des Données

Pour régénérer complètement les données de test :

```bash
# 1. Nettoyer les alertes existantes
php artisan incident-alerts:clear --force

# 2. Relancer le seeder
php artisan db:seed --class=IncidentAlertSeeder

# 3. Vérifier les résultats
php artisan tinker --execute="echo 'Total: ' . App\Models\IncidentAlert::count();"
```

---

*Cette documentation fait partie du système LogiX Laravel pour la gestion avancée des alertes d'incidents véhiculaires.*
