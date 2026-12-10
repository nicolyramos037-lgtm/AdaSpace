ALTER TABLE perfil_destaque
    MODIFY categoria ENUM('projeto', 'empresa', 'outro', 'publicacao', 'conquista', 'compartilhamento') NOT NULL;
