CREATE TABLE `agendamentos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `aluno_email` varchar(200) NOT NULL,
  `tutor_email` varchar(200) NOT NULL,
  `materia_id` int NOT NULL,
  `conteudo_id` int DEFAULT NULL,
  `dia_semana` enum('segunda','terca','quarta','quinta','sexta','sabado','domingo') NOT NULL,
  `data_aula` date NOT NULL,
  `horario` varchar(20) NOT NULL,
  `data_agendamento` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` enum('pendente','confirmado','cancelado','concluido') DEFAULT 'pendente',
  PRIMARY KEY (`id`),
  KEY `aluno_email` (`aluno_email`),
  KEY `tutor_email` (`tutor_email`),
  KEY `materia_id` (`materia_id`),
  KEY `conteudo_id` (`conteudo_id`),
  CONSTRAINT `agendamentos_ibfk_1` FOREIGN KEY (`aluno_email`) REFERENCES `usuario` (`email`) ON DELETE CASCADE,
  CONSTRAINT `agendamentos_ibfk_2` FOREIGN KEY (`tutor_email`) REFERENCES `usuario` (`email`) ON DELETE CASCADE,
  CONSTRAINT `agendamentos_ibfk_3` FOREIGN KEY (`materia_id`) REFERENCES `materias` (`id`),
  CONSTRAINT `agendamentos_ibfk_4` FOREIGN KEY (`conteudo_id`) REFERENCES `conteudos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `aulas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tutor_email` varchar(200) NOT NULL,
  `link_meet` varchar(200) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `backup_agendamentos` (
  `id` int NOT NULL DEFAULT '0',
  `aluno_email` varchar(200) NOT NULL,
  `tutor_email` varchar(200) NOT NULL,
  `materia_id` int NOT NULL,
  `conteudo_id` int DEFAULT NULL,
  `dia_semana` enum('segunda','terca','quarta','quinta','sexta','sabado','domingo') NOT NULL,
  `data_aula` date NOT NULL,
  `horario` enum('08h30-10h','10h30-12h00','13h30-15h','15h30-17h','17h30-19h00','19h30-21h00') NOT NULL,
  `data_agendamento` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` enum('pendente','confirmado','cancelado','concluido') DEFAULT 'pendente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `backup_tutor_disponibilidade` (
  `id` int NOT NULL DEFAULT '0',
  `tutor_email` varchar(200) NOT NULL,
  `data_disponivel` date NOT NULL,
  `horario` enum('08h30-10h','10h30-12h00','13h30-15h','15h30-17h','17h30-19h00','19h30-21h00') NOT NULL,
  `disponivel` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `banimentos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `data_expiracao` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  CONSTRAINT `banimentos_ibfk_1` FOREIGN KEY (`email`) REFERENCES `usuario` (`email`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `conteudos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `materia_id` int NOT NULL,
  `nome` varchar(150) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `materia_id` (`materia_id`),
  CONSTRAINT `conteudos_ibfk_1` FOREIGN KEY (`materia_id`) REFERENCES `materias` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `link_afiliado` (
  `tutor_id` varchar(200) NOT NULL,
  `link` varchar(255) NOT NULL,
  PRIMARY KEY (`tutor_id`),
  UNIQUE KEY `link` (`link`),
  CONSTRAINT `user_key` FOREIGN KEY (`tutor_id`) REFERENCES `usuario` (`email`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `materias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `color` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `pedidos_materias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `aluno_email` varchar(200) NOT NULL,
  `aluno_nome` varchar(300) NOT NULL,
  `materia_id` int NOT NULL,
  `materia_nome` varchar(100) NOT NULL,
  `data_pedido` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` enum('pendente','atendido','ignorado') DEFAULT 'pendente',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_pedido_aluno_materia` (`aluno_email`,`materia_id`),
  KEY `materia_id` (`materia_id`),
  CONSTRAINT `pedidos_materias_ibfk_1` FOREIGN KEY (`aluno_email`) REFERENCES `usuario` (`email`) ON DELETE CASCADE,
  CONSTRAINT `pedidos_materias_ibfk_2` FOREIGN KEY (`materia_id`) REFERENCES `materias` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `rate_limits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_email` varchar(255) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_action` (`user_email`,`action_type`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `solicitacoes_materias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `aluno_email` varchar(200) NOT NULL,
  `aluno_nome` varchar(300) NOT NULL,
  `materia_id` int NOT NULL,
  `materia_nome` varchar(100) NOT NULL,
  `conteudo_id` int DEFAULT NULL,
  `conteudo_nome` varchar(150) DEFAULT NULL,
  `dia_semana` enum('segunda','terca','quarta','quinta','sexta','sabado','domingo') DEFAULT NULL,
  `horario_inicio` varchar(20) DEFAULT NULL,
  `horario_fim` varchar(20) DEFAULT NULL,
  `data_solicitacao` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` enum('pendente','atendido','cancelado') DEFAULT 'pendente',
  `observacao` text,
  PRIMARY KEY (`id`),
  KEY `conteudo_id` (`conteudo_id`),
  KEY `idx_aluno` (`aluno_email`),
  KEY `idx_status` (`status`),
  KEY `idx_materia` (`materia_id`),
  CONSTRAINT `solicitacoes_materias_ibfk_1` FOREIGN KEY (`aluno_email`) REFERENCES `usuario` (`email`) ON DELETE CASCADE,
  CONSTRAINT `solicitacoes_materias_ibfk_2` FOREIGN KEY (`materia_id`) REFERENCES `materias` (`id`) ON DELETE CASCADE,
  CONSTRAINT `solicitacoes_materias_ibfk_3` FOREIGN KEY (`conteudo_id`) REFERENCES `conteudos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `to_be_confirmed_usuario` (
  `token_id` varchar(200) NOT NULL,
  `email` varchar(200) NOT NULL,
  `celular` varchar(20) DEFAULT NULL,
  `nome` varchar(300) NOT NULL,
  `senha` varchar(190) NOT NULL,
  `estado` varchar(100) NOT NULL,
  `municipio` varchar(120) NOT NULL,
  `estudante` varchar(150) NOT NULL,
  `ano` varchar(150) NOT NULL,
  `curso` varchar(150) NOT NULL,
  `horas` varchar(150) NOT NULL,
  `tipo_usuario` varchar(150) NOT NULL,
  `link_afiliado` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  PRIMARY KEY (`token_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tutor_conteudos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tutor_email` varchar(200) NOT NULL,
  `conteudo_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `tutor_email` (`tutor_email`),
  KEY `conteudo_id` (`conteudo_id`),
  CONSTRAINT `tutor_conteudos_ibfk_1` FOREIGN KEY (`tutor_email`) REFERENCES `usuario` (`email`) ON DELETE CASCADE,
  CONSTRAINT `tutor_conteudos_ibfk_2` FOREIGN KEY (`conteudo_id`) REFERENCES `conteudos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tutor_disponibilidade` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tutor_email` varchar(200) NOT NULL,
  `data_disponivel` date NOT NULL,
  `horario` varchar(20) NOT NULL,
  `disponivel` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_tutor_data_horario` (`tutor_email`,`data_disponivel`,`horario`),
  CONSTRAINT `tutor_disponibilidade_ibfk_1` FOREIGN KEY (`tutor_email`) REFERENCES `usuario` (`email`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tutor_horarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tutor_email` varchar(200) NOT NULL,
  `dia_semana` enum('segunda','terca','quarta','quinta','sexta','sabado','domingo') NOT NULL,
  `horario` enum('08h30-10h','10h30-12h00','13h30-15h','15h30-17h','17h30-19h00','19h30-21h00') NOT NULL,
  `disponivel` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `tutor_email` (`tutor_email`),
  CONSTRAINT `tutor_horarios_ibfk_1` FOREIGN KEY (`tutor_email`) REFERENCES `usuario` (`email`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tutor_materias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tutor_email` varchar(200) NOT NULL,
  `materia_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `tutor_email` (`tutor_email`),
  KEY `materia_id` (`materia_id`),
  CONSTRAINT `tutor_materias_ibfk_1` FOREIGN KEY (`tutor_email`) REFERENCES `usuario` (`email`) ON DELETE CASCADE,
  CONSTRAINT `tutor_materias_ibfk_2` FOREIGN KEY (`materia_id`) REFERENCES `materias` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `usuario` (
  `email` varchar(200) NOT NULL,
  `celular` varchar(20) DEFAULT NULL,
  `nome` varchar(300) NOT NULL,
  `senha` varchar(190) NOT NULL,
  `estado` varchar(100) NOT NULL,
  `municipio` varchar(120) NOT NULL,
  `estudante` varchar(150) NOT NULL,
  `ano` varchar(150) NOT NULL,
  `curso` varchar(150) NOT NULL,
  `horas` varchar(150) NOT NULL,
  `tipo_usuario` varchar(150) NOT NULL,
  `link_afiliado` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
