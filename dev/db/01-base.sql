-- Fresh Aigaion database at schema V2.23, for the local test stack.
-- Made from the original Aigaion 2.0 installer SQL, upgraded by Aigaion itself on the first
-- admin login, plus a guest account (user 6) with anonymous login enabled as in production.
-- Test accounts: admin/admin (installer default) and guest. Never use this on a server.


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `aigaiongeneral`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `aigaiongeneral` (
  `version` varchar(10) NOT NULL DEFAULT '',
  `releaseversion` varchar(10) NOT NULL,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `aigaiongeneral` WRITE;
/*!40000 ALTER TABLE `aigaiongeneral` DISABLE KEYS */;
INSERT INTO `aigaiongeneral` VALUES ('V2.23','2.0');
/*!40000 ALTER TABLE `aigaiongeneral` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attachments` (
  `pub_id` int unsigned NOT NULL DEFAULT '0',
  `location` varchar(255) NOT NULL DEFAULT '',
  `note` varchar(255) NOT NULL DEFAULT '',
  `ismain` enum('TRUE','FALSE') NOT NULL DEFAULT 'FALSE',
  `user_id` int NOT NULL DEFAULT '0',
  `mime` varchar(100) NOT NULL DEFAULT '',
  `name` varchar(255) NOT NULL DEFAULT '',
  `isremote` enum('TRUE','FALSE') NOT NULL DEFAULT 'FALSE',
  `att_id` int unsigned NOT NULL AUTO_INCREMENT,
  `read_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `edit_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `group_id` int unsigned NOT NULL DEFAULT '0',
  `derived_read_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `derived_edit_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  PRIMARY KEY (`att_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `attachments` WRITE;
/*!40000 ALTER TABLE `attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `attachments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `author`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `author` (
  `author_id` int unsigned NOT NULL AUTO_INCREMENT,
  `surname` varchar(255) NOT NULL,
  `von` varchar(255) NOT NULL DEFAULT '',
  `firstname` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL DEFAULT '',
  `institute` varchar(255) NOT NULL,
  `specialchars` enum('FALSE','TRUE') NOT NULL DEFAULT 'FALSE',
  `cleanname` varchar(255) NOT NULL DEFAULT '',
  `jr` varchar(255) DEFAULT '',
  `synonym_of` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `author` WRITE;
/*!40000 ALTER TABLE `author` DISABLE KEYS */;
/*!40000 ALTER TABLE `author` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `availablerights`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `availablerights` (
  `name` varchar(20) NOT NULL,
  `description` varchar(255) NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `availablerights` WRITE;
/*!40000 ALTER TABLE `availablerights` DISABLE KEYS */;
INSERT INTO `availablerights` VALUES ('attachment_edit','add, edit and delete attachments');
INSERT INTO `availablerights` VALUES ('attachment_read','read attachments');
INSERT INTO `availablerights` VALUES ('bookmarklist','use a persistent bookmarklist');
INSERT INTO `availablerights` VALUES ('database_manage','manage the database');
INSERT INTO `availablerights` VALUES ('edit_all_override','edit all attachments, publications, topics and notes, overriding access levels');
INSERT INTO `availablerights` VALUES ('export_email','export publications through email');
INSERT INTO `availablerights` VALUES ('note_edit','add, edit and delete own comments');
INSERT INTO `availablerights` VALUES ('note_read','read comments');
INSERT INTO `availablerights` VALUES ('publication_edit','add, edit and delete publications');
INSERT INTO `availablerights` VALUES ('read_all_override','read all attachments, publications, topics and notes, overriding access levels');
INSERT INTO `availablerights` VALUES ('request_copies','request copies of a publication from the author');
INSERT INTO `availablerights` VALUES ('topic_edit','add, edit and delete topics');
INSERT INTO `availablerights` VALUES ('topic_subscription','change own topic subscriptions');
INSERT INTO `availablerights` VALUES ('user_assign_rights','assign user rights');
INSERT INTO `availablerights` VALUES ('user_edit_all','edit all profiles (user rights not included)');
INSERT INTO `availablerights` VALUES ('user_edit_self','edit own profile (user rights not included)');
/*!40000 ALTER TABLE `availablerights` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `changehistory`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `changehistory` (
  `version` varchar(20) NOT NULL,
  `type` varchar(50) NOT NULL,
  `description` text NOT NULL,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `changehistory` WRITE;
/*!40000 ALTER TABLE `changehistory` DISABLE KEYS */;
INSERT INTO `changehistory` VALUES ('2.0.0.beta','bugfix,features,layout,security','\n              Aigaion 2.0 introduces many new features, among which:\n			\n			  Customizable access levels (public, intern, private) for publications, topics, notes and attachments\n			  Improved import and export code\n			  User group management\n			  Better support for guest users\n			  Modules for integrating login management with other systems such as wiki or CMS systems\n			  Persistent bookmark lists\n			  Improved topic assignment for publications\n			  Better update management\n			  Flexible sort options for publication list display\n			');
INSERT INTO `changehistory` VALUES ('2.0.1.beta','bugfix,features','The first bug reports on the beta release are fixed. Furthermore, automated install scripts have been added to the release.');
INSERT INTO `changehistory` VALUES ('2.0.2.beta','bugfix','Many bug fixes.');
INSERT INTO `changehistory` VALUES ('2.1.0','bugfix,features,layout,security','\n        Aigaion 2.1 is the first non-beta version of Aigaion.\n        \n        Besides solving a few security issues, it contains a multitude of new features and existing features have been improved in many ways.\n        Some examples are:\n        - export via email\n        - major improvements in the bibtex import facilities\n        - new handling of bibtex special characters, allowing many new characters and making it very simple to add new characters in the future\n        - an improved and more stable login module\n        - advanced search capabilities\n        \n        But there are also countless other improvements both small and large!\n         \n        Many thanks to our users who contributed ideas, code and extensive testing sessions!\n        ');
INSERT INTO `changehistory` VALUES ('2.1.1','bugfix','\n        Aigaion 2.1.1 is a bug fix release.\n        ');
INSERT INTO `changehistory` VALUES ('2.1.2','bugfix,features,layout','\n==================\nMAJOR IMPROVEMENTS\n==================\nBackup restore function is back  -- It is now possible again to restore\nold backups by entering the originally exported backup data into the\nrestore function from the maintenance page.\n===\nPerformance improvement -- several libraries have been improved to\noptimize the database access and speed up paginated display of large\nlists of publications.\n===\nInternationalisation -- Aigaion now officialy has multi-language\nsupport. Four languages are immediately available in this release,\nthanks to the hard work of Manuel Strehl, and the translators mentioned \non the translation wiki: Norwegian, German, English and Dutch.\n==================\nMINOR IMPROVEMENTS\n==================\nKeyword clouds -- Topic and author pages now show keyword clouds, with different\nfont sizes for the keywords depending on how important they are in the\npublications under a certain topic or for a certain author.\n===\nBibTeX to UTF8 conversion -- We have extended and improved the\nBibTeX2UTF8 conversions (and the other way around). In addition, we have\nwritten a set of testing functions to spot recurring bugs easier. \nThis was supported by heavy testing from Peter Mosses.\n===\nImport: better feedback and input checking -- The input data entered in\nthe import screen is tested more thoroughly for certain problems, and if\nthe import fails, a better feedback message is given.\n===\nTinyMCE editor for editing notes -- It is now possible to edit notes\nusing the great editor TinyMCE, which allows a WYSIWYG basic formatting\ninterface. To enable it, check the box in the configuration screen.\n===\nIE display cleanup -- Many display issues in Internet Explorer were fixed\n===\nDocumentation -- We have extended the in-code documentation and the\ndocumentation on the Wiki pages\n===\nNew CodeIgniter version -- Thanks to the help of Dennis Allerkamp,\nAigaion now runs on CodeIgniter version 1.7\n==================\n        ');
INSERT INTO `changehistory` VALUES ('2.2','bugfix,features,layout','\nIntroduction of custom fields for authors, topics and publications\nIntroduction of author aliases\nNew languages\nNew CodeIgniter version \nCustomizable publication summary\n        ');
/*!40000 ALTER TABLE `changehistory` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `config` (
  `setting` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  PRIMARY KEY (`setting`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `config` WRITE;
/*!40000 ALTER TABLE `config` DISABLE KEYS */;
INSERT INTO `config` VALUES ('ALLOWED_ATTACHMENT_EXTENSIONS','.doc,.gif,.gz,.htm,.html,.jpeg,.jpg,.pdf,.png,.ps,.tar,.tif,.tiff,.txt,.zip,.z');
INSERT INTO `config` VALUES ('ALLOW_ALL_EXTERNAL_ATTACHMENTS','FALSE');
INSERT INTO `config` VALUES ('ALWAYS_INCLUDE_PAPERS_FOR_TOPIC','TRUE');
INSERT INTO `config` VALUES ('ATT_DEFAULT_EDIT','intern');
INSERT INTO `config` VALUES ('ATT_DEFAULT_READ','intern');
INSERT INTO `config` VALUES ('BIBTEX_STRINGS_IN','');
INSERT INTO `config` VALUES ('CFG_ADMIN','Admin');
INSERT INTO `config` VALUES ('CFG_ADMINMAIL','admin@... (mail server)');
INSERT INTO `config` VALUES ('DEFAULTPREF_AUTHORDISPLAYSTYLE','fvl');
INSERT INTO `config` VALUES ('DEFAULTPREF_LANGUAGE','en');
INSERT INTO `config` VALUES ('DEFAULTPREF_LISTSTYLE','50');
INSERT INTO `config` VALUES ('DEFAULTPREF_SIMILAR_AUTHOR_TEST','c');
INSERT INTO `config` VALUES ('DEFAULTPREF_SUMMARYSTYLE','author');
INSERT INTO `config` VALUES ('DEFAULTPREF_THEME','default');
INSERT INTO `config` VALUES ('LOGIN_DEFAULT_ANON','6');
INSERT INTO `config` VALUES ('LOGIN_DELEGATES','');
INSERT INTO `config` VALUES ('LOGIN_DISABLE_INTERNAL_LOGIN','FALSE');
INSERT INTO `config` VALUES ('LOGIN_ENABLE_ANON','TRUE');
INSERT INTO `config` VALUES ('LOGIN_ENABLE_DELEGATED_LOGIN','FALSE');
INSERT INTO `config` VALUES ('LOGIN_MANAGE_GROUPS_THROUGH_EXTERNAL_MODULE','FALSE');
INSERT INTO `config` VALUES ('NOTE_DEFAULT_EDIT','intern');
INSERT INTO `config` VALUES ('NOTE_DEFAULT_READ','intern');
INSERT INTO `config` VALUES ('PUBLICATION_XREF_MERGE','FALSE');
INSERT INTO `config` VALUES ('PUB_DEFAULT_EDIT','intern');
INSERT INTO `config` VALUES ('PUB_DEFAULT_READ','intern');
INSERT INTO `config` VALUES ('SERVER_NOT_WRITABLE','FALSE');
INSERT INTO `config` VALUES ('SHOW_TOPICS_ON_FRONTPAGE','FALSE');
INSERT INTO `config` VALUES ('SHOW_TOPICS_ON_FRONTPAGE_LIMIT','5');
INSERT INTO `config` VALUES ('TOPIC_DEFAULT_EDIT','intern');
INSERT INTO `config` VALUES ('TOPIC_DEFAULT_READ','intern');
INSERT INTO `config` VALUES ('WINDOW_TITLE','A Web Based Annotated Bibliography');
/*!40000 ALTER TABLE `config` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `customfields`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customfields` (
  `entry_id` int unsigned NOT NULL AUTO_INCREMENT,
  `type_id` int unsigned NOT NULL,
  `object_id` int unsigned NOT NULL,
  `value` text NOT NULL,
  PRIMARY KEY (`entry_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customfields` WRITE;
/*!40000 ALTER TABLE `customfields` DISABLE KEYS */;
/*!40000 ALTER TABLE `customfields` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `customfieldsinfo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customfieldsinfo` (
  `type_id` int unsigned NOT NULL AUTO_INCREMENT,
  `type` enum('publication','author','topic') NOT NULL DEFAULT 'publication',
  `order` int unsigned NOT NULL DEFAULT '0',
  `name` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`type_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customfieldsinfo` WRITE;
/*!40000 ALTER TABLE `customfieldsinfo` DISABLE KEYS */;
/*!40000 ALTER TABLE `customfieldsinfo` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `grouprightsprofilelink`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grouprightsprofilelink` (
  `group_id` int NOT NULL,
  `rightsprofile_id` int NOT NULL,
  PRIMARY KEY (`group_id`,`rightsprofile_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `grouprightsprofilelink` WRITE;
/*!40000 ALTER TABLE `grouprightsprofilelink` DISABLE KEYS */;
INSERT INTO `grouprightsprofilelink` VALUES (2,1);
INSERT INTO `grouprightsprofilelink` VALUES (2,2);
INSERT INTO `grouprightsprofilelink` VALUES (2,3);
INSERT INTO `grouprightsprofilelink` VALUES (2,4);
INSERT INTO `grouprightsprofilelink` VALUES (3,3);
INSERT INTO `grouprightsprofilelink` VALUES (3,4);
INSERT INTO `grouprightsprofilelink` VALUES (4,2);
INSERT INTO `grouprightsprofilelink` VALUES (4,3);
INSERT INTO `grouprightsprofilelink` VALUES (4,4);
INSERT INTO `grouprightsprofilelink` VALUES (5,4);
/*!40000 ALTER TABLE `grouprightsprofilelink` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `keywords`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `keywords` (
  `keyword_id` int NOT NULL AUTO_INCREMENT,
  `keyword` text NOT NULL,
  `cleankeyword` text NOT NULL,
  PRIMARY KEY (`keyword_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `keywords` WRITE;
/*!40000 ALTER TABLE `keywords` DISABLE KEYS */;
/*!40000 ALTER TABLE `keywords` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `logintegration`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `logintegration` (
  `token` varchar(30) NOT NULL DEFAULT '',
  `time` int NOT NULL DEFAULT '0',
  `serial` int NOT NULL DEFAULT '0',
  `keepchecking` enum('TRUE','FALSE') NOT NULL DEFAULT 'FALSE',
  `status` enum('active','loggedout','loggedin') NOT NULL DEFAULT 'active',
  `sitename` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`token`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `logintegration` WRITE;
/*!40000 ALTER TABLE `logintegration` DISABLE KEYS */;
/*!40000 ALTER TABLE `logintegration` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notecrossrefid`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notecrossrefid` (
  `note_id` int NOT NULL,
  `xref_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notecrossrefid` WRITE;
/*!40000 ALTER TABLE `notecrossrefid` DISABLE KEYS */;
/*!40000 ALTER TABLE `notecrossrefid` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notes` (
  `note_id` int unsigned NOT NULL AUTO_INCREMENT,
  `pub_id` int unsigned NOT NULL DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `rights` enum('public','private') NOT NULL DEFAULT 'public',
  `text` mediumtext,
  `read_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `edit_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `group_id` int unsigned NOT NULL DEFAULT '0',
  `derived_read_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `derived_edit_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  PRIMARY KEY (`note_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notes` WRITE;
/*!40000 ALTER TABLE `notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `notes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `publication`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `publication` (
  `pub_id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL DEFAULT '0',
  `year` varchar(127) NOT NULL DEFAULT '',
  `actualyear` varchar(127) NOT NULL DEFAULT '',
  `title` mediumtext NOT NULL,
  `bibtex_id` varchar(255) NOT NULL,
  `report_type` varchar(255) NOT NULL DEFAULT '',
  `pub_type` enum('Article','Book','Booklet','Inbook','Incollection','Inproceedings','Manual','Mastersthesis','Misc','Phdthesis','Proceedings','Techreport','Unpublished') DEFAULT NULL,
  `survey` tinyint(1) NOT NULL DEFAULT '0',
  `mark` int NOT NULL DEFAULT '5',
  `series` varchar(127) NOT NULL DEFAULT '',
  `volume` varchar(127) NOT NULL DEFAULT '',
  `publisher` varchar(127) NOT NULL DEFAULT '',
  `location` varchar(127) NOT NULL DEFAULT '',
  `issn` varchar(32) NOT NULL DEFAULT '',
  `isbn` varchar(32) NOT NULL DEFAULT '',
  `firstpage` varchar(10) NOT NULL DEFAULT '0',
  `lastpage` varchar(10) NOT NULL DEFAULT '0',
  `journal` varchar(255) NOT NULL DEFAULT '',
  `booktitle` varchar(255) NOT NULL DEFAULT '',
  `number` varchar(255) NOT NULL DEFAULT '',
  `institution` varchar(255) NOT NULL DEFAULT '',
  `address` varchar(255) NOT NULL DEFAULT '',
  `chapter` varchar(127) NOT NULL DEFAULT '',
  `edition` varchar(255) NOT NULL DEFAULT '',
  `howpublished` varchar(255) NOT NULL DEFAULT '',
  `month` varchar(255) NOT NULL DEFAULT '',
  `organization` varchar(255) NOT NULL DEFAULT '',
  `school` varchar(255) NOT NULL DEFAULT '',
  `note` mediumtext NOT NULL,
  `abstract` mediumtext NOT NULL,
  `url` varchar(255) NOT NULL DEFAULT '',
  `doi` varchar(255) NOT NULL DEFAULT '',
  `crossref` varchar(255) NOT NULL,
  `namekey` varchar(255) NOT NULL,
  `userfields` mediumtext NOT NULL,
  `specialchars` enum('FALSE','TRUE') NOT NULL DEFAULT 'FALSE',
  `cleanjournal` varchar(255) NOT NULL DEFAULT '',
  `cleantitle` varchar(255) NOT NULL DEFAULT '',
  `cleanauthor` text,
  `read_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `edit_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `group_id` int unsigned NOT NULL DEFAULT '0',
  `derived_read_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `derived_edit_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `pages` varchar(255) NOT NULL DEFAULT '',
  `status` varchar(255) NOT NULL DEFAULT '',
  `coverimage` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`pub_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `publication` WRITE;
/*!40000 ALTER TABLE `publication` DISABLE KEYS */;
/*!40000 ALTER TABLE `publication` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `publicationauthorlink`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `publicationauthorlink` (
  `pub_id` int unsigned NOT NULL DEFAULT '0',
  `author_id` int unsigned NOT NULL DEFAULT '0',
  `rank` int unsigned NOT NULL DEFAULT '1',
  `is_editor` enum('Y','N') NOT NULL DEFAULT 'N',
  PRIMARY KEY (`pub_id`,`author_id`,`is_editor`),
  KEY `pub_id` (`pub_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `publicationauthorlink` WRITE;
/*!40000 ALTER TABLE `publicationauthorlink` DISABLE KEYS */;
/*!40000 ALTER TABLE `publicationauthorlink` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `publicationkeywordlink`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `publicationkeywordlink` (
  `pub_id` int NOT NULL,
  `keyword_id` int NOT NULL,
  PRIMARY KEY (`pub_id`,`keyword_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `publicationkeywordlink` WRITE;
/*!40000 ALTER TABLE `publicationkeywordlink` DISABLE KEYS */;
/*!40000 ALTER TABLE `publicationkeywordlink` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `rightsprofilerightlink`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rightsprofilerightlink` (
  `rightsprofile_id` int NOT NULL,
  `right_name` varchar(20) NOT NULL,
  PRIMARY KEY (`rightsprofile_id`,`right_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `rightsprofilerightlink` WRITE;
/*!40000 ALTER TABLE `rightsprofilerightlink` DISABLE KEYS */;
INSERT INTO `rightsprofilerightlink` VALUES (1,'database_manage');
INSERT INTO `rightsprofilerightlink` VALUES (1,'edit_all_override');
INSERT INTO `rightsprofilerightlink` VALUES (1,'read_all_override');
INSERT INTO `rightsprofilerightlink` VALUES (1,'user_assign_rights');
INSERT INTO `rightsprofilerightlink` VALUES (1,'user_edit_all');
INSERT INTO `rightsprofilerightlink` VALUES (2,'attachment_edit');
INSERT INTO `rightsprofilerightlink` VALUES (2,'note_edit');
INSERT INTO `rightsprofilerightlink` VALUES (2,'publication_edit');
INSERT INTO `rightsprofilerightlink` VALUES (2,'topic_edit');
INSERT INTO `rightsprofilerightlink` VALUES (2,'user_edit_self');
INSERT INTO `rightsprofilerightlink` VALUES (3,'attachment_read');
INSERT INTO `rightsprofilerightlink` VALUES (3,'bookmarklist');
INSERT INTO `rightsprofilerightlink` VALUES (3,'note_read');
INSERT INTO `rightsprofilerightlink` VALUES (3,'topic_subscription');
/*!40000 ALTER TABLE `rightsprofilerightlink` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `rightsprofiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rightsprofiles` (
  `rightsprofile_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(20) NOT NULL,
  PRIMARY KEY (`rightsprofile_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `rightsprofiles` WRITE;
/*!40000 ALTER TABLE `rightsprofiles` DISABLE KEYS */;
INSERT INTO `rightsprofiles` VALUES (1,'admin_rights');
INSERT INTO `rightsprofiles` VALUES (2,'editor_rights');
INSERT INTO `rightsprofiles` VALUES (3,'reader_rights');
INSERT INTO `rightsprofiles` VALUES (4,'guest_rights');
/*!40000 ALTER TABLE `rightsprofiles` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `topicpublicationlink`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `topicpublicationlink` (
  `topic_id` int unsigned NOT NULL DEFAULT '0',
  `pub_id` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`topic_id`,`pub_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `topicpublicationlink` WRITE;
/*!40000 ALTER TABLE `topicpublicationlink` DISABLE KEYS */;
/*!40000 ALTER TABLE `topicpublicationlink` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `topics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `topics` (
  `topic_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `cleanname` varchar(255) DEFAULT NULL,
  `description` mediumtext,
  `url` varchar(255) NOT NULL DEFAULT '',
  `user_id` int unsigned NOT NULL DEFAULT '0',
  `read_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `edit_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `group_id` int unsigned NOT NULL DEFAULT '0',
  `derived_read_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  `derived_edit_access_level` enum('private','public','intern','group') NOT NULL DEFAULT 'intern',
  PRIMARY KEY (`topic_id`),
  KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `topics` WRITE;
/*!40000 ALTER TABLE `topics` DISABLE KEYS */;
INSERT INTO `topics` VALUES (1,'Top','','No description. This topic is in itself not relevant, it is just a \'topmost parent\' for the topic hierarchy.','',0,'public','intern',0,'public','intern');
/*!40000 ALTER TABLE `topics` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `topictopiclink`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `topictopiclink` (
  `source_topic_id` int NOT NULL DEFAULT '0',
  `target_topic_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`source_topic_id`),
  KEY `target_topic_id` (`target_topic_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COMMENT='Hierarchy of topics; typed relations';
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `topictopiclink` WRITE;
/*!40000 ALTER TABLE `topictopiclink` DISABLE KEYS */;
/*!40000 ALTER TABLE `topictopiclink` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `userbookmarklists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `userbookmarklists` (
  `user_id` int NOT NULL,
  `pub_id` int NOT NULL,
  PRIMARY KEY (`user_id`,`pub_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `userbookmarklists` WRITE;
/*!40000 ALTER TABLE `userbookmarklists` DISABLE KEYS */;
/*!40000 ALTER TABLE `userbookmarklists` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `usergrouplink`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usergrouplink` (
  `user_id` int NOT NULL,
  `group_id` int NOT NULL,
  PRIMARY KEY (`user_id`,`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `usergrouplink` WRITE;
/*!40000 ALTER TABLE `usergrouplink` DISABLE KEYS */;
INSERT INTO `usergrouplink` VALUES (6,5);
/*!40000 ALTER TABLE `usergrouplink` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `userpublicationmark`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `userpublicationmark` (
  `pub_id` int NOT NULL DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `mark` enum('','1','2','3','4','5') NOT NULL DEFAULT '3',
  `hasread` enum('y','n') NOT NULL DEFAULT 'y',
  PRIMARY KEY (`pub_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `userpublicationmark` WRITE;
/*!40000 ALTER TABLE `userpublicationmark` DISABLE KEYS */;
/*!40000 ALTER TABLE `userpublicationmark` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `userrights`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `userrights` (
  `user_id` int NOT NULL,
  `right_name` varchar(20) NOT NULL,
  PRIMARY KEY (`right_name`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `userrights` WRITE;
/*!40000 ALTER TABLE `userrights` DISABLE KEYS */;
INSERT INTO `userrights` VALUES (1,'attachment_edit');
INSERT INTO `userrights` VALUES (1,'attachment_read');
INSERT INTO `userrights` VALUES (6,'attachment_read');
INSERT INTO `userrights` VALUES (1,'bookmarklist');
INSERT INTO `userrights` VALUES (1,'database_manage');
INSERT INTO `userrights` VALUES (1,'edit_all_override');
INSERT INTO `userrights` VALUES (1,'note_edit');
INSERT INTO `userrights` VALUES (1,'note_edit_all');
INSERT INTO `userrights` VALUES (1,'note_edit_self');
INSERT INTO `userrights` VALUES (1,'note_read');
INSERT INTO `userrights` VALUES (6,'note_read');
INSERT INTO `userrights` VALUES (1,'publication_edit');
INSERT INTO `userrights` VALUES (1,'read_all_override');
INSERT INTO `userrights` VALUES (1,'topic_edit');
INSERT INTO `userrights` VALUES (1,'topic_subscription');
INSERT INTO `userrights` VALUES (1,'user_assign_rights');
INSERT INTO `userrights` VALUES (1,'user_edit_all');
INSERT INTO `userrights` VALUES (1,'user_edit_self');
/*!40000 ALTER TABLE `userrights` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `theme` varchar(255) NOT NULL DEFAULT 'darkdefault',
  `password_invalidated` enum('TRUE','FALSE') NOT NULL DEFAULT 'FALSE',
  `newwindowforatt` enum('TRUE','FALSE') NOT NULL DEFAULT 'FALSE',
  `summarystyle` varchar(255) NOT NULL DEFAULT 'author',
  `authordisplaystyle` varchar(255) NOT NULL DEFAULT 'vlf',
  `liststyle` smallint NOT NULL DEFAULT '0',
  `login` varchar(20) NOT NULL DEFAULT '',
  `password` varchar(255) NOT NULL DEFAULT '',
  `initials` varchar(10) DEFAULT NULL,
  `firstname` varchar(255) DEFAULT NULL,
  `betweenname` varchar(10) DEFAULT NULL,
  `surname` varchar(255) DEFAULT NULL,
  `csname` varchar(10) DEFAULT NULL,
  `abbreviation` varchar(10) NOT NULL DEFAULT '',
  `email` varchar(255) DEFAULT NULL,
  `u_rights` tinyint NOT NULL DEFAULT '0',
  `lastreviewedtopic` int NOT NULL DEFAULT '1',
  `type` enum('group','anon','normal','external') NOT NULL DEFAULT 'normal',
  `lastupdatecheck` int unsigned NOT NULL DEFAULT '0',
  `exportinbrowser` enum('TRUE','FALSE') NOT NULL DEFAULT 'TRUE',
  `utf8bibtex` enum('TRUE','FALSE') NOT NULL DEFAULT 'FALSE',
  `language` varchar(20) NOT NULL DEFAULT 'english',
  `similar_author_test` varchar(20) NOT NULL DEFAULT 'default',
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'default','FALSE','TRUE','title','fvl',50,'admin','21232f297a57a5a743894a0e4a801fc3','AA','Admin','the','Admin',NULL,'ADM','',0,1,'normal',4102444800,'TRUE','FALSE','en','default');
INSERT INTO `users` VALUES (2,'darkdefault','FALSE','FALSE','author','vlf',0,'','',NULL,NULL,NULL,'admins',NULL,'adm_grp','',0,1,'group',0,'TRUE','FALSE','en','default');
INSERT INTO `users` VALUES (3,'darkdefault','FALSE','FALSE','author','vlf',0,'','',NULL,NULL,NULL,'readers',NULL,'read_grp','',0,1,'group',0,'TRUE','FALSE','en','default');
INSERT INTO `users` VALUES (4,'darkdefault','FALSE','FALSE','author','vlf',0,'','',NULL,NULL,NULL,'editors',NULL,'ed_grp','',0,1,'group',0,'TRUE','FALSE','en','default');
INSERT INTO `users` VALUES (5,'darkdefault','FALSE','FALSE','author','vlf',0,'','',NULL,NULL,NULL,'guests',NULL,'gue_grp','',0,1,'group',0,'TRUE','FALSE','en','default');
INSERT INTO `users` VALUES (6,'default','FALSE','FALSE','author','fvl',50,'guest','',NULL,'Guest',NULL,'Guest',NULL,'GST','',0,1,'anon',0,'TRUE','FALSE','en','default');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `usertopiclink`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usertopiclink` (
  `collapsed` int NOT NULL DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `topic_id` int NOT NULL DEFAULT '0',
  `star` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`user_id`,`topic_id`),
  KEY `topic_id` (`topic_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `usertopiclink` WRITE;
/*!40000 ALTER TABLE `usertopiclink` DISABLE KEYS */;
INSERT INTO `usertopiclink` VALUES (0,1,1,0);
INSERT INTO `usertopiclink` VALUES (0,2,1,0);
INSERT INTO `usertopiclink` VALUES (0,3,1,0);
INSERT INTO `usertopiclink` VALUES (0,4,1,0);
INSERT INTO `usertopiclink` VALUES (0,5,1,0);
INSERT INTO `usertopiclink` VALUES (0,6,1,0);
/*!40000 ALTER TABLE `usertopiclink` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

