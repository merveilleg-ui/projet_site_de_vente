-- phpMyAdmin SQL Dump
-- version 5.1.2
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost:3306
-- Généré le : dim. 29 nov. 2026 à 17:52
-- Version du serveur : 5.7.24
-- Version de PHP : 8.3.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `jokeys`
--

-- --------------------------------------------------------

--
-- Structure de la table `articles`
--

CREATE TABLE `articles` (
  `id_art` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `quantite` int(11) DEFAULT NULL,
  `prix` float NOT NULL,
  `url_photo` varchar(100) NOT NULL,
  `description` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Déchargement des données de la table `articles`
--

INSERT INTO `articles` (`id_art`, `nom`, `quantite`, `prix`, `url_photo`, `description`) VALUES
(1, 'Porte-clé Megumi', 100, 10, 'images/megumi.png', 'Porte-clé Megumi\nLongueur/largeur:8cm/5cm\nMatériau:Plastique'),
(2, 'Porte-clé Itadori', 53, 7, 'images/itadori.png', 'Porte-clé Itadori\nLongueur/largeur:9cm/5cm\nMatériau:Plastique'),
(3, 'Porte-clé Gojo', 22, 8, 'images/gojo.png', 'Porte-clé Gojo\nLongueur/largeur:9cm/5cm\nMatériau:Plastique'),
(4, 'Porte-clé Geto', 0, 10, 'images/geto.png', 'Porte-clé Geto\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(5, 'Porte-clé Chigiri', 25, 10, 'images/chigiri.png', 'Porte-clé Chigiri\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique '),
(6, 'Porte-clé Maki', 56, 10, 'images/maki.png', 'Porte-clé Maki\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique '),
(7, 'Porte-clé Sanemi', 21, 10, 'images/sanemi.png', 'Porte-clé Sanemi\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique '),
(8, 'Porte-clé Shinobu', 4, 10, 'images/shinobu.png', 'Porte-clé Shinobu\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(9, 'Porte-clé Shoto', 100, 10, 'images/shoto.png', 'Porte-clé Shoto\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(10, 'Porte clé Yor', 40, 10, 'images/yor.png', 'Porte-clé Yor\r\nLongueur/largeur:8cm/5cm\r\nMatériau:Plastique'),
(11, 'Porte-clé Gaara', 100, 10, 'images/gaara.png', 'Porte-clé Gaara\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(12, 'Porte-clé Gyomei', 100, 10, 'images/gyomei.png', 'Porte-clé Gyomei\r\nLongueur/largeur:10cm/5cm\r\nMatériau:Plastique'),
(13, 'Porte-clé Obanai', 99, 10, 'images/obanai.png', 'Porte-clé Obanai\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(14, 'Porte-clé Mitsuri', 100, 10, 'images/mitsuri.png', 'Porte-clé Mitsuri\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(15, 'Porte-clé Hinata', 100, 10, 'images/hinata.png', 'Porte-clé Hinata\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(16, 'Porte-clé Kageyama', 100, 10, 'images/kageyama.png', 'Porte-clé Kageyama\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(17, 'Porte-clé Kuroo', 100, 10, 'images/kuroo.png', 'Porte-clé Kuroo\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(18, 'Porte-clé Tsuyu', 50, 10, 'images/tsuyu.png', 'Porte-clé Tsuyu\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(19, 'Porte-clé Sanji', 43, 10, 'images/sanji.png', 'Porte-clé Sanji\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(20, 'Porte-clé Oikawa', 60, 10, 'images/oikawa.png', 'Porte-clé Oikawa\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(21, 'Porte-clé Nanami', 35, 10, 'images/nanami.png', 'Porte-clé Nanami\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(22, 'Porte-clé Anya', 55, 10, 'images/anya.png', 'Porte-clé Anya\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(23, 'Porte-clé Ceasar', 27, 10, 'images/ceasar.png', 'Porte-clé Ceasar\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(24, 'Porte-clé Dio', 32, 8, 'images/dio.png', 'Porte-clé Dio\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(25, 'Porte-clé Levi', 36, 10, 'images/levi.png', 'Porte-clé Levi\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(26, 'Porte-clé Sakura', 43, 10, 'images/sakura.png', 'Porte-clé Sakura\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(27, 'Porte-clé Sasha', 24, 12, 'images/sasha.png', 'Porte-clé Sasha\r\nLongueur/largeur:9cm/5cm\r\nMatériau:Plastique'),
(28, 'Porte-clé Nobara', 33, 8, 'images/nobara.png', 'Porte-clé Nobara\nLongueur/largeur:9cm/5cm\nMatériau:Plastique'),
(29, 'Porte-clé Sawako et Kazehaya', 6, 18, 'images/sawakoxkazehaya.png', '2 Porte-clés Sawako et Kazehaya\nLongueur/largeur:9cm/5cm\nMatériau:Plastique'),
(30, 'Porte-clé Joseph', 32, 10, 'images/joseph.png', 'Porte-clé Joseph Joestar\nLongueur/largeur:9cm/5cm\nMatériau:Plastique');

-- --------------------------------------------------------

--
-- Structure de la table `clients`
--

CREATE TABLE `clients` (
  `id_client` int(11) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `prenom` varchar(255) NOT NULL,
  `adresse` text NOT NULL,
  `numero` varchar(12) NOT NULL,
  `mail` varchar(255) NOT NULL,
  `mdp` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Déchargement des données de la table `clients`
--

INSERT INTO `clients` (`id_client`, `nom`, `prenom`, `adresse`, `numero`, `mail`, `mdp`) VALUES
(1, 'BKP', 'Iris', 'Cnd', '0606060606', 'iris@gmail.com', '$2y$10$7FoP1Kv4PP.n6/HOGOikS.8uFjrHRbOUbFHDcT4asLNW/7YLCBjdS'),
(2, 'Brando', 'Diego', 'UK', '0202020202', 'diego@gmail.com', '$2y$10$2by1baVRLIwwIpX3BSYSJuLFjIxRAkU5/YWVa/ILfu5wB2YJ.s0pe'),
(3, 'GOUSSANOU', 'Merveille', 'france', '0404040404', 'joka@gmail.com', '$2y$10$KDswgt0PnC.8Hg3UwRhDW.1ILbcWWGSKcNksVt4igdZgZzdlJoVPm'),
(4, 'Miss', 'Milady', 'somewhere', '0101010101', 'test@gmail.com', '$2y$10$wArznHTLuI.UpPmZQd77uOTKo8bYfUQtuH0NC7oXNbd/ludGckZYC'),
(5, 'testeur', 'testeur', 'testeur', '12121212', 'testeur@gmail.com', '$2y$10$bD8FE3i/Z5.bNshQgxGD3OneVKwiwjpye0SCOZg5OJCJ/rO/JNh9G'),
(6, 't', 't', 'h', '12121212', 'testmail@gmail.com', '$2y$10$lpfWKTT5GxxGke9oIDAWY.Mukd5aRasgFZFmpcuFeVRdVF898oYhy'),
(7, 'Acheteur', 'Anonyme', 'ici', '0000000000', 'monadresse@gmail.com', '$2y$10$qVHMHJRa9tyEDjSGI7r.a.B.mk2LOmGD.hOLf5ZmNK3zTlLM4FRQS');

-- --------------------------------------------------------

--
-- Structure de la table `commandes`
--

CREATE TABLE `commandes` (
  `id_commande` int(11) NOT NULL,
  `id_art` int(11) NOT NULL,
  `id_client` int(11) NOT NULL,
  `quantite` int(11) NOT NULL,
  `envoi` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Déchargement des données de la table `commandes`
--

INSERT INTO `commandes` (`id_commande`, `id_art`, `id_client`, `quantite`, `envoi`) VALUES
(1, 3, 4, 1, 0),
(2, 1, 4, 1, 0),
(3, 2, 4, 1, 0),
(4, 2, 4, 1, 0),
(5, 4, 4, 2, 0),
(6, 10, 1, 1, 0),
(7, 1, 4, 2, 0),
(8, 5, 4, 1, 0),
(9, 1, 4, 1, 0),
(10, 2, 4, 1, 0),
(11, 19, 4, 1, 0),
(12, 19, 1, 1, 0),
(13, 13, 7, 1, 0);

-- --------------------------------------------------------

--
-- Structure de la table `commentaires`
--

CREATE TABLE `commentaires` (
  `id_commentaire` int(11) NOT NULL,
  `id_art` int(11) NOT NULL,
  `id_client` int(11) NOT NULL,
  `note` tinyint(1) NOT NULL,
  `commentaire` varchar(1000) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `commentaires`
--

INSERT INTO `commentaires` (`id_commentaire`, `id_art`, `id_client`, `note`, `commentaire`, `created_at`) VALUES
(1, 10, 1, 5, 'yorrr', '2026-11-27 08:30:30'),
(2, 3, 4, 2, 'well', '2026-11-27 08:41:29'),
(3, 19, 4, 5, 'SANJI!!', '2026-11-27 08:43:55'),
(4, 19, 1, 5, 'nice product', '2026-11-27 08:44:39'),
(5, 13, 7, 5, 'GOOD', '2026-11-27 09:14:58');

-- --------------------------------------------------------

--
-- Structure de la table `commentaires_likes`
--

CREATE TABLE `commentaires_likes` (
  `id_commentaire` int(11) NOT NULL,
  `id_client` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `commentaires_likes`
--

INSERT INTO `commentaires_likes` (`id_commentaire`, `id_client`) VALUES
(3, 1),
(4, 1);

-- --------------------------------------------------------

--
-- Structure de la table `messages`
--

CREATE TABLE `messages` (
  `id_message` int(11) NOT NULL,
  `id_client` int(11) NOT NULL,
  `message` varchar(256) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Structure de la table `questions`
--

CREATE TABLE `questions` (
  `id_question` int(11) NOT NULL,
  `id_art` int(11) NOT NULL,
  `id_client` int(11) NOT NULL,
  `contenu` varchar(1000) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `questions`
--

INSERT INTO `questions` (`id_question`, `id_art`, `id_client`, `contenu`, `created_at`) VALUES
(1, 6, 1, 'What is it made of', '2026-11-27 08:39:07'),
(3, 18, 7, 'how is it?', '2026-11-27 08:50:52');

-- --------------------------------------------------------

--
-- Structure de la table `reponses`
--

CREATE TABLE `reponses` (
  `id_reponse` int(11) NOT NULL,
  `id_question` int(11) NOT NULL,
  `id_reponse_parent` int(11) DEFAULT NULL,
  `id_client` int(11) NOT NULL,
  `contenu` varchar(1000) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `reponses`
--

INSERT INTO `reponses` (`id_reponse`, `id_question`, `id_reponse_parent`, `id_client`, `contenu`, `created_at`) VALUES
(2, 3, NULL, 1, 'kinda cute ngl', '2026-11-27 08:51:28'),
(3, 3, 2, 7, 'resistant?', '2026-11-27 08:52:26'),
(4, 3, 3, 1, 'Pretty much', '2026-11-27 08:53:00'),
(5, 3, 4, 7, 'alright thanks', '2026-11-27 08:54:43');

-- --------------------------------------------------------

--
-- Structure de la table `reservations`
--

CREATE TABLE `reservations` (
  `id_reservation` int(11) NOT NULL,
  `id_art` int(11) NOT NULL,
  `id_client` int(11) NOT NULL,
  `quantite` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expire_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `articles`
--
ALTER TABLE `articles`
  ADD PRIMARY KEY (`id_art`);

--
-- Index pour la table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id_client`);

--
-- Index pour la table `commandes`
--
ALTER TABLE `commandes`
  ADD PRIMARY KEY (`id_commande`),
  ADD KEY `fk_commandes_client` (`id_client`),
  ADD KEY `fk_commandes_article` (`id_art`);

--
-- Index pour la table `commentaires`
--
ALTER TABLE `commentaires`
  ADD PRIMARY KEY (`id_commentaire`),
  ADD KEY `commentaire_article` (`id_art`),
  ADD KEY `commentaire_client` (`id_client`);

--
-- Index pour la table `commentaires_likes`
--
ALTER TABLE `commentaires_likes`
  ADD PRIMARY KEY (`id_commentaire`,`id_client`),
  ADD KEY `fk_likes_client` (`id_client`);

--
-- Index pour la table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id_message`),
  ADD KEY `message_date` (`created_at`),
  ADD KEY `message_client` (`id_client`);

--
-- Index pour la table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id_question`),
  ADD KEY `question_article` (`id_art`),
  ADD KEY `fk_questions_client` (`id_client`);

--
-- Index pour la table `reponses`
--
ALTER TABLE `reponses`
  ADD PRIMARY KEY (`id_reponse`),
  ADD KEY `reponse_question` (`id_question`),
  ADD KEY `fk_reponses_client` (`id_client`),
  ADD KEY `reponse_parent` (`id_reponse_parent`);

--
-- Index pour la table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id_reservation`),
  ADD UNIQUE KEY `reservation_client_article` (`id_art`,`id_client`),
  ADD KEY `reservation_expiration` (`expire_at`),
  ADD KEY `reservation_client` (`id_client`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `articles`
--
ALTER TABLE `articles`
  MODIFY `id_art` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT pour la table `clients`
--
ALTER TABLE `clients`
  MODIFY `id_client` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `commandes`
--
ALTER TABLE `commandes`
  MODIFY `id_commande` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT pour la table `commentaires`
--
ALTER TABLE `commentaires`
  MODIFY `id_commentaire` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `messages`
--
ALTER TABLE `messages`
  MODIFY `id_message` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `questions`
--
ALTER TABLE `questions`
  MODIFY `id_question` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `reponses`
--
ALTER TABLE `reponses`
  MODIFY `id_reponse` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id_reservation` int(11) NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `commandes`
--
ALTER TABLE `commandes`
  ADD CONSTRAINT `fk_commandes_article` FOREIGN KEY (`id_art`) REFERENCES `articles` (`id_art`),
  ADD CONSTRAINT `fk_commandes_client` FOREIGN KEY (`id_client`) REFERENCES `clients` (`id_client`);

--
-- Contraintes pour la table `commentaires`
--
ALTER TABLE `commentaires`
  ADD CONSTRAINT `fk_commentaires_article` FOREIGN KEY (`id_art`) REFERENCES `articles` (`id_art`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_commentaires_client` FOREIGN KEY (`id_client`) REFERENCES `clients` (`id_client`) ON DELETE CASCADE;

--
-- Contraintes pour la table `commentaires_likes`
--
ALTER TABLE `commentaires_likes`
  ADD CONSTRAINT `fk_likes_client` FOREIGN KEY (`id_client`) REFERENCES `clients` (`id_client`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_likes_commentaire` FOREIGN KEY (`id_commentaire`) REFERENCES `commentaires` (`id_commentaire`) ON DELETE CASCADE;

--
-- Contraintes pour la table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_messages_client` FOREIGN KEY (`id_client`) REFERENCES `clients` (`id_client`) ON DELETE CASCADE;

--
-- Contraintes pour la table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `fk_questions_article` FOREIGN KEY (`id_art`) REFERENCES `articles` (`id_art`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_questions_client` FOREIGN KEY (`id_client`) REFERENCES `clients` (`id_client`) ON DELETE CASCADE;

--
-- Contraintes pour la table `reponses`
--
ALTER TABLE `reponses`
  ADD CONSTRAINT `fk_reponses_client` FOREIGN KEY (`id_client`) REFERENCES `clients` (`id_client`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reponses_parent` FOREIGN KEY (`id_reponse_parent`) REFERENCES `reponses` (`id_reponse`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reponses_question` FOREIGN KEY (`id_question`) REFERENCES `questions` (`id_question`) ON DELETE CASCADE;

--
-- Contraintes pour la table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `fk_reservations_article` FOREIGN KEY (`id_art`) REFERENCES `articles` (`id_art`),
  ADD CONSTRAINT `fk_reservations_client` FOREIGN KEY (`id_client`) REFERENCES `clients` (`id_client`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
