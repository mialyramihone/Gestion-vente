# 📦 Gestion de Vente

> Guide d'installation complet sous WampServer

---

## 📋 Table des matières

1. [Copier le projet dans WampServer](#1-copier-le-projet-dans-wampserver)
2. [Démarrer WampServer](#2-démarrer-wampserver)
3. [Créer la base de données](#3-créer-la-base-de-données)
4. [Ajouter les triggers](#4-ajouter-les-triggers)
5. [Configurer la connexion](#5-configurer-la-connexion)
6. [Lancer l'application](#6-lancer-lapplication)
7. [Dépannage rapide](#️-dépannage-rapide)

---

## 1. Copier le projet dans WampServer

Placez le dossier du projet dans :

```
C:/wamp64/www/gestion_vente
```

Ou via Git :

```bash
git clone https://github.com/mialyramihone/Gestion-vente.git
```

> 💡 **Astuce :** Si WampServer est installé ailleurs, adaptez le chemin.

---

## 2. Démarrer WampServer

Lancez WampServer depuis le bureau. L'icône doit devenir 🟢 **VERTE**.

> ⚠️ Si l'icône est 🟠 **ORANGE**, arrêtez Skype/Teams ou changez le port Apache.

---

## 3. Créer la base de données

Accédez à phpMyAdmin : `http://localhost/phpmyadmin`

Exécutez cette requête SQL :

```sql
CREATE DATABASE IF NOT EXISTS gestion_vente;
USE gestion_vente;

-- Table clients
CREATE TABLE clients (
    id_client INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE,
    telephone VARCHAR(20)
);

-- Table produits
CREATE TABLE produits (
    id_produit INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prix_vente DECIMAL(10,2) NOT NULL,
    stock_actuel INT DEFAULT 0
);

-- Table ventes
CREATE TABLE ventes (
    id_vente INT PRIMARY KEY AUTO_INCREMENT,
    id_client INT,
    date_vente DATETIME DEFAULT CURRENT_TIMESTAMP,
    montant_total DECIMAL(10,2) DEFAULT 0
);
```

---

## 4. Ajouter les triggers

Les triggers s'exécutent automatiquement. Exécutez ces requêtes :

```sql
DELIMITER //

-- Trigger 1 : Diminuer le stock après vente
CREATE TRIGGER diminuer_stock
AFTER INSERT ON details_vente
FOR EACH ROW
BEGIN
    UPDATE produits 
    SET stock_actuel = stock_actuel - NEW.quantite
    WHERE id_produit = NEW.id_produit;
END //

-- Trigger 2 : Vérifier le stock avant vente
CREATE TRIGGER verifier_stock
BEFORE INSERT ON details_vente
FOR EACH ROW
BEGIN
    DECLARE stock_dispo INT;
    SELECT stock_actuel INTO stock_dispo FROM produits WHERE id_produit = NEW.id_produit;
    IF stock_dispo < NEW.quantite THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock insuffisant';
    END IF;
END //

DELIMITER ;
```

---

## 5. Configurer la connexion

Créez un fichier `config/database.php` :

```php
<?php
$host = 'localhost';
$dbname = 'gestion_vente';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Connexion réussie !";
} catch(PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>
```

---

## 6. Lancer l'application

Ouvrez votre navigateur et tapez :

```
http://localhost/gestion_vente
```

> ✅ Vous devriez voir la page d'accueil de l'application.

---

## 🛠️ Dépannage rapide

| Problème | Solution |
|---|---|
| Icône Wamp orange | Arrêtez Skype/Teams ou changez le port Apache |
| Erreur 403 | Vérifiez les droits du dossier `www` |
| Base de données inconnue | Exécutez d'abord le `CREATE DATABASE` |
| Trigger ne fonctionne pas | Vérifiez que la table existe avant de créer le trigger |

---

📧 **Auteur :** Mialy Ramihone | 📅 **Dernière mise à jour :** Avril 2026
