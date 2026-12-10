CREATE TABLE IF NOT EXISTS perfil_usuario (
    id_usuario INT NOT NULL,
    titulo_profissional VARCHAR(150) NULL,
    localizacao VARCHAR(150) NULL,
    sobre TEXT NULL,
    formacao TEXT NULL,
    experiencia TEXT NULL,
    linkedin_url VARCHAR(255) NULL,
    github_url VARCHAR(255) NULL,
    portfolio_url VARCHAR(255) NULL,
    foto_perfil VARCHAR(255) NULL,
    imagem_capa VARCHAR(255) NULL,
    PRIMARY KEY (id_usuario),
    CONSTRAINT fk_perfil_usuario_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario (id_usuario)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuario_habilidade (
    id_usuario INT NOT NULL,
    habilidade VARCHAR(80) NOT NULL,
    PRIMARY KEY (id_usuario, habilidade),
    CONSTRAINT fk_usuario_habilidade_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario (id_usuario)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
