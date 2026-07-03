CREATE TABLE membros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    ativo TINYINT(1) DEFAULT 1
);

CREATE TABLE funcoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL
);

CREATE TABLE eventos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data DATE NOT NULL,
    local VARCHAR(100) NOT NULL,
    horario TIME NULL,
    tipo VARCHAR(100) NOT NULL,
    gerado_automaticamente TINYINT(1) DEFAULT 1
);

CREATE TABLE escalas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evento_id INT NOT NULL,
    funcao_id INT NOT NULL,
    membro_id INT NULL,
    FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE CASCADE,
    FOREIGN KEY (funcao_id) REFERENCES funcoes(id),
    FOREIGN KEY (membro_id) REFERENCES membros(id)
);

CREATE TABLE repertorio (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    artista VARCHAR(150),
    tom_original VARCHAR(5) NOT NULL,
    video_id VARCHAR(20),
    duracao VARCHAR(20),
    bloco VARCHAR(50),
    posicao INT DEFAULT 0
);

CREATE TABLE cifras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    musica_id INT NOT NULL,
    conteudo_txt MEDIUMTEXT NOT NULL,
    FOREIGN KEY (musica_id) REFERENCES repertorio(id) ON DELETE CASCADE
);

CREATE TABLE diagramas_acorde (
    id INT AUTO_INCREMENT PRIMARY KEY,
    acorde VARCHAR(10) NOT NULL,
    instrumento ENUM('violao','teclado') NOT NULL,
    posicoes VARCHAR(50),
    UNIQUE KEY acorde_instrumento (acorde, instrumento)
);