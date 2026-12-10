CREATE TABLE IF NOT EXISTS perfil_destaque (
    id_destaque INT NOT NULL AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    categoria ENUM('projeto', 'empresa', 'outro') NOT NULL,
    titulo VARCHAR(100) NOT NULL,
    descricao VARCHAR(500) NOT NULL DEFAULT '',
    url VARCHAR(255) NOT NULL,
    PRIMARY KEY (id_destaque),
    KEY perfil_destaque_usuario (id_usuario, id_destaque),
    CONSTRAINT perfil_destaque_usuario_fk FOREIGN KEY (id_usuario)
        REFERENCES usuario (id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
