

```markdown
# Gestion de Vente

Application de gestion des ventes - Installation sous WampServer

## Prérequis

- Windows 10/11
- WampServer installé (version 3.x recommandée)

## Installation

### 1. Copier le projet dans WampServer

Clonez ou copiez ce projet dans le dossier `www` de WampServer :

```bash
# Chemin typique de WampServer
C:/wamp64/www/gestion_vente
```

**Méthodes :**

- **Git :** `git clone https://github.com/mialyramihone/Gestion-vente.git`
- **Manuel :** Téléchargez le ZIP et extrayez-le dans `C:/wamp64/www/gestion_vente`

### 2. Démarrer WampServer

- Lancez WampServer
- Vérifiez que l'icône dans la barre des tâches devient **verte** (Apache + MySQL actifs)

### 3. Configurer la base de données

Ouvrez phpMyAdmin : http://localhost/phpmyadmin

#### Créer la base de données

```sql
CREATE DATABASE IF NOT EXISTS gestion_vente;
USE gestion_vente;
```

#### Créer les tables principales

```sql
-- Exemple : table produits
CREATE TABLE produits (
    id_produit INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prix_vente DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0
);

-- Exemple : table ventes
CREATE TABLE ventes (
    id_vente INT PRIMARY KEY AUTO_INCREMENT,
    date_vente DATETIME DEFAULT CURRENT_TIMESTAMP,
    montant_total DECIMAL(10,2)
);

-- Ajoutez ici vos autres tables
```

#### Ajouter vos triggers

```sql
-- Exemple : trigger qui met à jour le stock après une vente
DELIMITER //
CREATE TRIGGER update_stock_apres_vente
AFTER INSERT ON details_vente
FOR EACH ROW
BEGIN
    UPDATE produits 
    SET stock = stock - NEW.quantite 
    WHERE id_produit = NEW.id_produit;
END//
DELIMITER ;

-- Ajoutez vos autres triggers ici
```

#### Insérer les données initiales (si besoin)

```sql
INSERT INTO produits (nom, prix_vente, stock) VALUES
('Produit A', 1500.00, 50),
('Produit B', 2500.00, 30);
```

### 4. Configurer la connexion à la base de données

Modifiez le fichier de configuration (`config/db.php` ou similaire) :

```php
<?php
$host = 'localhost';
$dbname = 'gestion_vente';
$username = 'root';
$password = '';  // Mot de passe par défaut sous WampServer

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
```

### 5. Lancer l'application

Dans votre navigateur : http://localhost/gestion_vente

## Structure des fichiers (schéma)

```
gestion_vente/
├── index.php
├── config/
│   └── db.php
├── sql/
│   ├── schema.sql
│   └── triggers.sql
├── css/
├── js/
└── README.md
```

## Dépannage

| Problème | Solution |
|----------|----------|
| Icône Wamp orange | Vérifiez qu'aucun autre serveur (Skype, Teams) n'utilise le port 80 |
| Erreur 403 Forbidden | Vérifiez les droits du dossier `gestion_vente` |
| "Base de données inconnue" | Exécutez d'abord le `CREATE DATABASE` |
| Erreur de trigger | Assurez-vous que la table référencée existe avant de créer le trigger |

## Export de la base de données

Pour sauvegarder votre base avec tous les triggers :

```bash
mysqldump -u root -p --routines gestion_vente > backup_complet.sql
```

## Auteur

Mialy Ramihone


**Donnez-moi ces éléments, et je réécrirai le README avec vos vrais noms de tables, colonnes et triggers !**
