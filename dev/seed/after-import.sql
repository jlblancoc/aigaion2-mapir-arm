-- Applied by dev/make-seed.sh after seed.bib is imported through the application.
-- Adds what BibTeX cannot carry: public access, userfields, topics and attachments.

UPDATE publication
   SET read_access_level = 'public', derived_read_access_level = 'public',
       edit_access_level = 'intern', derived_edit_access_level = 'intern';

-- Userfields: image and ranking (Q1 T1), a tercile limit (14/21), a legacy bare
-- image URL, and a last-place journal (Q4 T3); the rest have none.
UPDATE publication SET userfields = 'img_url=https%3A%2F%2Fexample.org%2Fimg%2Fruiz2024mapping.png,rank_indexname=JCR,rank_pos_in_category=3,rank_num_in_category=40,rank_cat_name=Robotics,impact_factor=4.2'
 WHERE bibtex_id = 'ruiz2024mapping';
UPDATE publication SET userfields = 'rank_pos_in_category=14,rank_num_in_category=21,rank_cat_name=Agricultural%20Engineering'
 WHERE bibtex_id = 'ruiz2024second';
UPDATE publication SET userfields = 'https://example.org/img/ortega2021estimation.png'
 WHERE bibtex_id = 'ortega2021estimation';
UPDATE publication SET userfields = 'rank_indexname=SJR,rank_pos_in_category=40,rank_num_in_category=40'
 WHERE bibtex_id = 'nunez2018control';

-- Topics: Robotics > Field robots, and Solar energy, under the root topic (1)
INSERT INTO topics (topic_id, name, cleanname, description, url, user_id, read_access_level, edit_access_level,
                    group_id, derived_read_access_level, derived_edit_access_level)
VALUES (2, 'Robotics', 'robotics', 'Robotics research line', '', 1, 'public', 'intern', 0, 'public', 'intern'),
       (3, 'Field robots', 'field robots', '', '', 1, 'public', 'intern', 0, 'public', 'intern'),
       (4, 'Solar energy', 'solar energy', '', '', 1, 'public', 'intern', 0, 'public', 'intern');
INSERT INTO topictopiclink (source_topic_id, target_topic_id) VALUES (2, 1), (3, 2), (4, 1);
INSERT INTO topicpublicationlink (topic_id, pub_id)
  SELECT 2, pub_id FROM publication
   WHERE bibtex_id IN ('ruiz2024mapping', 'herrera2023slam', 'navarro2012calibration', 'vandenberg2019book', 'herrera2014report');
INSERT INTO topicpublicationlink (topic_id, pub_id)
  SELECT 3, pub_id FROM publication
   WHERE bibtex_id IN ('ruiz2024second', 'gonzalez2023planning', 'kowalski2015review', 'ruiz2016thesis', 'gonzalez2017msc',
                       'herrera2019collection');
INSERT INTO topicpublicationlink (topic_id, pub_id)
  SELECT 4, pub_id FROM publication
   WHERE bibtex_id IN ('ortega2021estimation', 'nunez2018control', 'ortega2020chapter', 'ortega2022patent');

-- Remote attachments, as most real entries have (the first one is what the export views link)
INSERT INTO attachments (pub_id, location, note, ismain, user_id, mime, name, isremote,
                         read_access_level, edit_access_level, group_id, derived_read_access_level, derived_edit_access_level)
  SELECT pub_id, CONCAT('https://example.org/papers/', bibtex_id, '.pdf'), '', 'TRUE', 1, 'application/pdf',
         CONCAT(bibtex_id, '.pdf'), 'TRUE', 'public', 'intern', 0, 'public', 'intern'
    FROM publication
   WHERE bibtex_id IN ('ruiz2024mapping', 'nunez2018control', 'herrera2023slam', 'ruiz2016thesis');

-- A publication custom field, set on one publication
INSERT INTO customfieldsinfo (type_id, type, `order`, name) VALUES (1, 'publication', 0, 'Project');
INSERT INTO customfields (type_id, object_id, value)
  SELECT 1, pub_id, 'EX-2024-001' FROM publication WHERE bibtex_id = 'ruiz2024mapping';
