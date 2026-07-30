-- Reproduzierbare Phase-19-Demodaten
SET NAMES utf8mb4;
INSERT INTO app_settings(setting_key,setting_value) VALUES
('product_name','easyDidak DataForm Demo'),('schema_baseline','phase19-clean'),('demo_data_version','1');
INSERT INTO users(username,password_hash,role,active) VALUES
('admin.demo','$2y$12$EgEekTG7VeAyRMvNL61wFePz5P/mG4.u5l3vc5fNXfqWVv9yViOQq','admin',1),
('editor.demo','$2y$12$EgEekTG7VeAyRMvNL61wFePz5P/mG4.u5l3vc5fNXfqWVv9yViOQq','editor',1),
('viewer.demo','$2y$12$EgEekTG7VeAyRMvNL61wFePz5P/mG4.u5l3vc5fNXfqWVv9yViOQq','viewer',1);

CREATE TABLE demo_categories (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE demo_articles (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,category_id INT UNSIGNED NULL,title VARCHAR(180) NOT NULL,body TEXT NULL,published TINYINT(1) NOT NULL DEFAULT 0,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,KEY idx_demo_articles_category(category_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO demo_categories(name) VALUES ('Grundlagen'),('Relationen'),('Pakete');
INSERT INTO demo_articles(category_id,title,body,published) VALUES
(1,'Erster Demo-Datensatz','Prüft Textfelder und Sichtbarkeit.',1),
(2,'Relationsbeispiel','Prüft die Kategorieauswahl.',1),
(3,'Entwurf','Prüft nicht veröffentlichte Datensätze.',0);
INSERT INTO dataform_forms(id,name,table_name,description,form_title,submit_label,success_message,records_per_page,css_class,show_description,allow_create,allow_update,allow_delete,is_active) VALUES
(1,'Demo-Artikel','demo_articles','Reproduzierbares DataForm für die Datenbankabnahme.','Demo-Artikel verwalten','Artikel speichern','Artikel wurde gespeichert.',20,'demo-articles-form',1,1,1,1,1);
INSERT INTO dataform_fields(form_id,column_name,label,widget_type,is_required,is_visible,is_readonly,sort_order) VALUES
(1,'id','ID','number',0,1,1,10),
(1,'category_id','Kategorie','select',0,1,0,20),
(1,'title','Titel','text',1,1,0,30),
(1,'body','Inhalt','textarea',0,1,0,40),
(1,'published','Veröffentlicht','checkbox',0,1,0,50);
UPDATE dataform_fields SET relation_table='demo_categories',relation_value_column='id',relation_label_column='name',empty_option_label='Bitte wählen' WHERE form_id=1 AND column_name='category_id';
INSERT INTO dataform_relations(name,source_table,source_field,relation_type,target_table,target_value_column,target_label_column,widget_type,empty_option_label,is_active) VALUES
('Demo-Artikel zu Kategorie','demo_articles','category_id','one_to_many','demo_categories','id','name','select','Bitte wählen',1);
