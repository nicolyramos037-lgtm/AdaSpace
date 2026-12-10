ALTER TABLE perfil_usuario ADD COLUMN IF NOT EXISTS descricao_curta VARCHAR(160) NOT NULL DEFAULT '';
CREATE TABLE IF NOT EXISTS perfil_amizade (
    menor INT NOT NULL,
    maior INT NOT NULL,
    solicitante INT NOT NULL,
    aceita BOOLEAN NOT NULL DEFAULT FALSE,
    PRIMARY KEY (menor, maior),
    KEY (maior),
    FOREIGN KEY (menor) REFERENCES usuario(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (maior) REFERENCES usuario(id_usuario) ON DELETE CASCADE,
    CHECK (menor < maior AND solicitante IN (menor, maior))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS perfil_seguidor (
    seguido INT NOT NULL,
    seguidor INT NOT NULL,
    PRIMARY KEY (seguido, seguidor),
    FOREIGN KEY (seguido) REFERENCES usuario(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (seguidor) REFERENCES usuario(id_usuario) ON DELETE CASCADE,
    CHECK (seguido <> seguidor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS perfil_publicacao_reacao (
    publicacao INT NOT NULL,
    autor INT NOT NULL,
    tipo ENUM('curtida', 'compartilhamento') NOT NULL,
    PRIMARY KEY (publicacao, autor, tipo),
    FOREIGN KEY (publicacao) REFERENCES perfil_destaque(id_destaque) ON DELETE CASCADE,
    FOREIGN KEY (autor) REFERENCES usuario(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS perfil_publicacao_comentario (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    publicacao INT NOT NULL,
    autor INT NOT NULL,
    texto VARCHAR(500) NOT NULL,
    KEY (publicacao, id),
    FOREIGN KEY (publicacao) REFERENCES perfil_destaque(id_destaque) ON DELETE CASCADE,
    FOREIGN KEY (autor) REFERENCES usuario(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
