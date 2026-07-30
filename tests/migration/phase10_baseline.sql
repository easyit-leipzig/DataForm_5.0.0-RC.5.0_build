SET NAMES utf8mb4;
CREATE TABLE courses(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(150) NOT NULL,teacher_id INT UNSIGNED NULL,region_id INT UNSIGNED NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE teachers(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE students(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE course_student(course_id INT UNSIGNED NOT NULL,student_id INT UNSIGNED NOT NULL,PRIMARY KEY(course_id,student_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE regions(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,country_code VARCHAR(2) NOT NULL,name VARCHAR(150) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE dataform_forms(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL UNIQUE,table_name VARCHAR(64) NOT NULL,description TEXT NULL,is_active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE dataform_fields(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,form_id BIGINT UNSIGNED NOT NULL,column_name VARCHAR(64) NOT NULL,label VARCHAR(150) NOT NULL,widget_type VARCHAR(40) NOT NULL DEFAULT 'text',placeholder VARCHAR(255) NULL,help_text VARCHAR(500) NULL,is_required TINYINT(1) NOT NULL DEFAULT 0,is_visible TINYINT(1) NOT NULL DEFAULT 1,is_readonly TINYINT(1) NOT NULL DEFAULT 0,sort_order INT NOT NULL DEFAULT 0,relation_table VARCHAR(64) NULL,relation_value_column VARCHAR(64) NULL,relation_label_column VARCHAR(64) NULL,empty_option_label VARCHAR(150) NULL,junction_table VARCHAR(64) NULL,junction_local_column VARCHAR(64) NULL,junction_target_column VARCHAR(64) NULL,UNIQUE KEY uq_dataform_field(form_id,column_name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE dataform_relations(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,source_table VARCHAR(64) NOT NULL,source_field VARCHAR(64) NOT NULL,relation_type VARCHAR(30) NOT NULL,target_table VARCHAR(64) NOT NULL,target_value_column VARCHAR(64) NOT NULL,target_label_column VARCHAR(64) NOT NULL,junction_table VARCHAR(64) NULL,junction_source_column VARCHAR(64) NULL,junction_target_column VARCHAR(64) NULL,widget_type VARCHAR(40) NOT NULL DEFAULT 'select',empty_option_label VARCHAR(150) NULL,is_active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO teachers(name) VALUES('Herr Thiele'),('Frau Beispiel');
INSERT INTO students(name) VALUES('Anna'),('Ben'),('Cem');
INSERT INTO regions(country_code,name) VALUES('DE','Nord'),('DE','Süd'),('SE','Stockholm');
INSERT INTO courses(title,teacher_id,region_id) VALUES('Mathematik',1,1),('Physik',2,2);
INSERT INTO course_student VALUES(1,1),(1,2),(2,3);
INSERT INTO dataform_forms(id,name,table_name,description,is_active) VALUES(1,'Kursverwaltung','courses','Phase-10-Testformular',1);
INSERT INTO dataform_fields(form_id,column_name,label,widget_type,is_required,is_visible,is_readonly,sort_order,relation_table,relation_value_column,relation_label_column,empty_option_label,junction_table,junction_local_column,junction_target_column) VALUES
(1,'id','ID','number',0,0,1,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL),
(1,'title','Bezeichnung','text',1,1,0,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL),
(1,'teacher_id','Lehrkraft','select',0,1,0,2,'teachers','id','name','Bitte wählen',NULL,NULL,NULL),
(1,'region_id','Region','select',0,1,0,3,'regions','id','name','Bitte wählen',NULL,NULL,NULL),
(1,'students','Teilnehmer','many_to_many',0,1,0,4,'students','id','name',NULL,'course_student','course_id','student_id');
INSERT INTO dataform_relations(name,source_table,source_field,relation_type,target_table,target_value_column,target_label_column,junction_table,junction_source_column,junction_target_column,widget_type,is_active) VALUES
('Kurs-Lehrkraft','courses','teacher_id','many_to_one','teachers','id','name',NULL,NULL,NULL,'select',1),
('Kurs-Teilnehmer','courses','id','many_to_many','students','id','name','course_student','course_id','student_id','many_to_many',1);
