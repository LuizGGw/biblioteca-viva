-- Sistema Biblioteca Viva - Tecnologias para Internet II (Trabalho Momento II)
-- Execute este script inteiro (phpMyAdmin > Importar, ou: mysql -u root < biblioteca.sql)
CREATE DATABASE IF NOT EXISTS biblioteca_tpi2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE biblioteca_tpi2;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS historico, emprestimos, livros, leitores, autores, editoras, categorias, usuarios;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL,
  login VARCHAR(20) NOT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  perfil ENUM('admin','bibliotecario') NOT NULL DEFAULT 'bibliotecario'
) ENGINE=InnoDB;
CREATE TABLE autores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  nacionalidade VARCHAR(50) NOT NULL,
  data_nascimento DATE NULL,
  email VARCHAR(120) NULL,
  biografia TEXT NULL
) ENGINE=InnoDB;
CREATE TABLE editoras (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE livros (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(150) NOT NULL,
  isbn VARCHAR(13) NOT NULL UNIQUE,
  autor_id INT NOT NULL,
  editora_id INT NOT NULL,
  categoria_id INT NOT NULL,
  ano SMALLINT NOT NULL,
  exemplares INT NOT NULL DEFAULT 1,
  FOREIGN KEY (autor_id) REFERENCES autores(id),
  FOREIGN KEY (editora_id) REFERENCES editoras(id),
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
) ENGINE=InnoDB;
CREATE TABLE leitores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  cpf CHAR(11) NOT NULL UNIQUE,
  email VARCHAR(120) NOT NULL,
  telefone VARCHAR(11) NOT NULL,
  endereco VARCHAR(200) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE emprestimos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  leitor_id INT NOT NULL,
  livro_id INT NOT NULL,
  data_emprestimo DATE NOT NULL,
  data_prevista DATE NOT NULL,
  observacao VARCHAR(255) NULL,
  data_devolucao DATE NULL,
  multa DECIMAL(8,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (leitor_id) REFERENCES leitores(id),
  FOREIGN KEY (livro_id) REFERENCES livros(id)
) ENGINE=InnoDB;

CREATE TABLE historico (
  id INT AUTO_INCREMENT PRIMARY KEY,
  acao VARCHAR(100) NOT NULL,
  usuario VARCHAR(100) NOT NULL,
  sucesso BOOLEAN NOT NULL,
  data DATETIME NOT NULL
);

-- Dados iniciais (usuário padrão: admin / admin123)
INSERT INTO usuarios (nome,email,login,senha,perfil) VALUES ('Administrador','admin@biblioteca.com','admin','$2y$10$cbC200wGgVwWFZOcDlh0nOFgqUQmzTu1nqYQgGke.Sd6YoqDfFQpO','admin');
INSERT INTO editoras (nome) VALUES ('Companhia das Letras'),('Rocco'),('Editora Record'),('Intrínseca');
INSERT INTO categorias (nome) VALUES ('Romance'),('Ficção Científica'),('Técnico'),('Infantil'),('História');
INSERT INTO autores (nome,nacionalidade,data_nascimento,email,biografia) VALUES
 ('Machado de Assis','Brasileira','1839-06-21',NULL,'Fundador da Academia Brasileira de Letras.'),
 ('Clarice Lispector','Brasileira','1920-12-10',NULL,'Escritora e jornalista brasileira.');
INSERT INTO livros (titulo,isbn,autor_id,editora_id,categoria_id,ano,exemplares) VALUES
 ('Dom Casmurro','9788535911664',1,1,1,1899,3),
 ('A Hora da Estrela','9788532508126',2,2,1,1977,2);
