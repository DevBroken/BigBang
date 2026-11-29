-- ============================================================
-- BigBang - Datos de prueba (Fake Seed Data)
-- Prefijo de tablas: bigbang_
-- Contraseña de todos los usuarios: password123
-- Ejecutar después de correr las migraciones.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- Truncar tablas (idempotente: se puede ejecutar varias veces)
-- ------------------------------------------------------------
TRUNCATE TABLE `bigbang_categories`;
TRUNCATE TABLE `bigbang_members`;
TRUNCATE TABLE `bigbang_member_config`;
TRUNCATE TABLE `bigbang_posts`;
TRUNCATE TABLE `bigbang_comments`;
TRUNCATE TABLE `bigbang_votes`;
TRUNCATE TABLE `bigbang_favorites`;
TRUNCATE TABLE `bigbang_follows`;
TRUNCATE TABLE `bigbang_notifications`;
TRUNCATE TABLE `bigbang_conversations`;
TRUNCATE TABLE `bigbang_conversation_participants`;
TRUNCATE TABLE `bigbang_messages`;
TRUNCATE TABLE `bigbang_menu_items`;

-- ------------------------------------------------------------
-- Categorías
-- ------------------------------------------------------------
INSERT INTO `bigbang_categories` (`id`, `parent_id`, `name`, `slug`, `description`, `icon`, `color`, `sort_order`, `is_active`, `posts_count`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Tecnología', 'tecnologia', 'Noticias y discusiones sobre tecnología, software y hardware.', 'cpu', '#0A84FF', 1, 1, 0, NOW(), NOW()),
(2, NULL, 'Gaming', 'gaming', 'Videojuegos, consolas y cultura gamer.', 'gamepad', '#FF375F', 2, 1, 0, NOW(), NOW()),
(3, NULL, 'Ciencia', 'ciencia', 'Descubrimientos, investigación y divulgación científica.', 'flask', '#30D158', 3, 1, 0, NOW(), NOW()),
(4, NULL, 'Arte y Diseño', 'arte-y-diseno', 'Ilustración, diseño gráfico, fotografía y creatividad.', 'palette', '#BF5AF2', 4, 1, 0, NOW(), NOW()),
(5, NULL, 'Programación', 'programacion', 'Lenguajes, frameworks, bugs y buenas prácticas.', 'code', '#FF9F0A', 5, 1, 0, NOW(), NOW()),
(6, 5, 'PHP', 'php', 'Todo sobre PHP y su ecosistema.', 'php', '#777777', 1, 1, 0, NOW(), NOW()),
(7, 5, 'JavaScript', 'javascript', 'JS, TS, Node y frameworks frontend.', 'javascript', '#FFD60A', 2, 1, 0, NOW(), NOW());

-- ------------------------------------------------------------
-- Usuarios (members)
-- password: password123 -> $2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze
-- ------------------------------------------------------------
INSERT INTO `bigbang_members` (`id`, `username`, `email`, `password`, `role`, `rank_id`, `points`, `posts_count`, `comments_count`, `is_active`, `is_banned`, `register_ip`, `last_ip`, `last_active`, `last_login`, `registered_at`, `created_at`, `updated_at`) VALUES
(2,  'lucia_dev',   'lucia@bigbang.test',      '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user',  8,  6100,  5, 28, 1, 0, INET6_ATON('192.168.1.10'), INET6_ATON('192.168.1.10'), UNIX_TIMESTAMP() - 3600, UNIX_TIMESTAMP() - 3600, UNIX_TIMESTAMP() - 86400*80, NOW(), NOW()),
(3,  'marco_codes', 'marco@bigbang.test',      '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user',  7,  3200,  4, 15, 1, 0, INET6_ATON('192.168.1.11'), INET6_ATON('192.168.1.11'), UNIX_TIMESTAMP() - 7200, UNIX_TIMESTAMP() - 7200, UNIX_TIMESTAMP() - 86400*60, NOW(), NOW()),
(4,  'sofia_art',   'sofia@bigbang.test',      '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user',  6,  1600,  2, 9,  1, 0, INET6_ATON('192.168.1.12'), INET6_ATON('192.168.1.12'), UNIX_TIMESTAMP() - 86400, UNIX_TIMESTAMP() - 86400, UNIX_TIMESTAMP() - 86400*45, NOW(), NOW()),
(5,  'diego_gamer','diego@bigbang.test',      '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user',  5,  850,   6, 33, 1, 0, INET6_ATON('192.168.1.13'), INET6_ATON('192.168.1.13'), UNIX_TIMESTAMP() - 1800, UNIX_TIMESTAMP() - 1800, UNIX_TIMESTAMP() - 86400*30, NOW(), NOW()),
(6,  'ana_sci',     'ana@bigbang.test',        '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 4, 420, 3, 7, 1, 0, INET6_ATON('192.168.1.14'), INET6_ATON('192.168.1.14'), UNIX_TIMESTAMP() - 5400, UNIX_TIMESTAMP() - 5400, UNIX_TIMESTAMP() - 86400*20, NOW(), NOW()),
(7,  'pablo_web',   'pablo@bigbang.test',      '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user',  3,  180,   2, 4,  1, 0, INET6_ATON('192.168.1.15'), INET6_ATON('192.168.1.15'), UNIX_TIMESTAMP() - 9000, UNIX_TIMESTAMP() - 9000, UNIX_TIMESTAMP() - 86400*12, NOW(), NOW()),
(8,  'elena_mod',   'elena@bigbang.test',      '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'mod',   9,  12800, 4, 21, 1, 0, INET6_ATON('192.168.1.16'), INET6_ATON('192.168.1.16'), UNIX_TIMESTAMP() - 600, UNIX_TIMESTAMP() - 600, UNIX_TIMESTAMP() - 86400*90, NOW(), NOW()),
(9,  'tomi_vip',    'tomi@bigbang.test',       '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'vip',   7,  3400,  1, 6,  1, 0, INET6_ATON('192.168.1.17'), INET6_ATON('192.168.1.17'), UNIX_TIMESTAMP() - 12000, UNIX_TIMESTAMP() - 12000, UNIX_TIMESTAMP() - 86400*55, NOW(), NOW()),
(10, 'nora_new',    'nora@bigbang.test',       '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user',  2,  60,    1, 2,  1, 0, INET6_ATON('192.168.1.18'), INET6_ATON('192.168.1.18'), UNIX_TIMESTAMP() - 15000, UNIX_TIMESTAMP() - 15000, UNIX_TIMESTAMP() - 86400*5, NOW(), NOW()),
(11, 'ivan_bot',    'ivan@bigbang.test',       '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user',  1,  5,     0, 0,  1, 0, INET6_ATON('192.168.1.19'), INET6_ATON('192.168.1.19'), UNIX_TIMESTAMP() - 20000, UNIX_TIMESTAMP() - 20000, UNIX_TIMESTAMP() - 86400*1, NOW(), NOW()),
-- Cuenta admin real (Miguel92) y cuentas de prueba: se guardan con sus hashes
-- actuales para que el login siga funcionando después de un db:reset.
(1,  'Miguel92',    'joelmiguelvalente@gmail.com', '$argon2id$v=19$m=131072,t=4,p=2$TkZGUUhUcXlOOHJxUkhrbQ$RLgj4ImTUhZbde5PTaBJXLjbtf5b/79t/9/u76yltN8', 'admin', 1, 0, 1, 6, 1, 0, INET6_ATON('127.0.0.1'), INET6_ATON('127.0.0.1'), UNIX_TIMESTAMP() - 3600, UNIX_TIMESTAMP() - 3600, 1794343180, NOW(), NOW()),
(12, 'testuser123', 'testuser123@test.com',    '$argon2id$v=19$m=131072,t=4,p=2$OUh3bEFHMS8wMkZEams0Uw$MvADrCIN0GMpjBeMkPgZA9AFk/RDUZIRet/wgR/5BmM', 'user', 1, 0, 0, 0, 1, 0, INET6_ATON('127.0.0.1'), NULL, UNIX_TIMESTAMP() - 1800, UNIX_TIMESTAMP() - 1800, 1794403199, NOW(), NOW()),
(13, 'Tomas26',     'tomasin@devshop.test',    '$argon2id$v=19$m=131072,t=4,p=2$UW5Udk5ucFRMWW1sak9KNA$GubI3mWCw/moUxSRzLt5HAGegEyEaQis+gHXnwENz08', 'user', 1, 0, 0, 0, 1, 0, INET6_ATON('127.0.0.1'), NULL, UNIX_TIMESTAMP() - 1800, UNIX_TIMESTAMP() - 1800, 1794403341, NOW(), NOW()),
-- Usuarios demo extra para el sidebar del perfil (seguidores / siguiendo)
(14, 'karla_ux',    'karla@bigbang.test',      '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 3, 340,  0, 0, 1, 0, INET6_ATON('192.168.1.20'), INET6_ATON('192.168.1.20'), UNIX_TIMESTAMP() - 4200,  UNIX_TIMESTAMP() - 4200,  UNIX_TIMESTAMP() - 86400*26, NOW(), NOW()),
(15, 'bruno_php',   'bruno@bigbang.test',      '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 4, 980,  0, 0, 1, 0, INET6_ATON('192.168.1.21'), INET6_ATON('192.168.1.21'), UNIX_TIMESTAMP() - 9800,  UNIX_TIMESTAMP() - 9800,  UNIX_TIMESTAMP() - 86400*24, NOW(), NOW()),
(16, 'vale_k',      'vale@bigbang.test',       '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 3, 220,  0, 0, 1, 0, INET6_ATON('192.168.1.22'), INET6_ATON('192.168.1.22'), UNIX_TIMESTAMP() - 15400, UNIX_TIMESTAMP() - 15400, UNIX_TIMESTAMP() - 86400*22, NOW(), NOW()),
(17, 'leo_devops',  'leo@bigbang.test',        '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 4, 760,  0, 0, 1, 0, INET6_ATON('192.168.1.23'), INET6_ATON('192.168.1.23'), UNIX_TIMESTAMP() - 21000, UNIX_TIMESTAMP() - 21000, UNIX_TIMESTAMP() - 86400*20, NOW(), NOW()),
(18, 'mars_design', 'mars@bigbang.test',       '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 3, 150,  0, 0, 1, 0, INET6_ATON('192.168.1.24'), INET6_ATON('192.168.1.24'), UNIX_TIMESTAMP() - 26500, UNIX_TIMESTAMP() - 26500, UNIX_TIMESTAMP() - 86400*18, NOW(), NOW()),
(19, 'cami_data',   'cami@bigbang.test',       '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 3, 410,  0, 0, 1, 0, INET6_ATON('192.168.1.25'), INET6_ATON('192.168.1.25'), UNIX_TIMESTAMP() - 32000, UNIX_TIMESTAMP() - 32000, UNIX_TIMESTAMP() - 86400*16, NOW(), NOW()),
(20, 'rody_qa',     'rody@bigbang.test',       '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 2, 90,   0, 0, 1, 0, INET6_ATON('192.168.1.26'), INET6_ATON('192.168.1.26'), UNIX_TIMESTAMP() - 38000, UNIX_TIMESTAMP() - 38000, UNIX_TIMESTAMP() - 86400*14, NOW(), NOW()),
(21, 'gaby_seo',    'gaby@bigbang.test',       '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 3, 280,  0, 0, 1, 0, INET6_ATON('192.168.1.27'), INET6_ATON('192.168.1.27'), UNIX_TIMESTAMP() - 44000, UNIX_TIMESTAMP() - 44000, UNIX_TIMESTAMP() - 86400*12, NOW(), NOW()),
(22, 'fede_3d',     'fede@bigbang.test',       '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 2, 60,   0, 0, 1, 0, INET6_ATON('192.168.1.28'), INET6_ATON('192.168.1.28'), UNIX_TIMESTAMP() - 50000, UNIX_TIMESTAMP() - 50000, UNIX_TIMESTAMP() - 86400*10, NOW(), NOW()),
(23, 'luz_ml',      'luz@bigbang.test',        '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 3, 190,  0, 0, 1, 0, INET6_ATON('192.168.1.29'), INET6_ATON('192.168.1.29'), UNIX_TIMESTAMP() - 56000, UNIX_TIMESTAMP() - 56000, UNIX_TIMESTAMP() - 86400*8,  NOW(), NOW()),
(24, 'nico_hash',   'nico@bigbang.test',       '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 3, 330,  0, 0, 1, 0, INET6_ATON('192.168.1.30'), INET6_ATON('192.168.1.30'), UNIX_TIMESTAMP() - 62000, UNIX_TIMESTAMP() - 62000, UNIX_TIMESTAMP() - 86400*6,  NOW(), NOW()),
(25, 'dani_ops',    'dani@bigbang.test',       '$2y$12$V66yETEyGqPX/8z/pn8lNuruxlBI039xmCUXiZJr1CpHyyMkP/oze', 'user', 3, 250,  0, 0, 1, 0, INET6_ATON('192.168.1.31'), INET6_ATON('192.168.1.31'), UNIX_TIMESTAMP() - 68000, UNIX_TIMESTAMP() - 68000, UNIX_TIMESTAMP() - 86400*4,  NOW(), NOW());

-- ------------------------------------------------------------
-- Configuración de usuarios (member_config)
-- ------------------------------------------------------------
INSERT INTO `bigbang_member_config` (`user_id`, `avatar`, `cover`, `bio`, `website`, `location`, `gender`, `country_code`, `birthdate`, `signature`, `social_links`, `notification_prefs`, `theme_preference`, `created_at`, `updated_at`) VALUES
(2,  NULL, NULL, 'Desarrolladora full-stack apasionada por PHP y Vue.', 'https://lucia.dev', 'Madrid', 'female', 'ES', '1995-04-12', 'Code is poetry.', NULL, NULL, 'dark', NOW(), NOW()),
(3,  NULL, NULL, 'Backend developer. Me gusta refactorear código legacy.', NULL, 'Barcelona', 'male', 'ES', '1992-08-23', NULL, NULL, NULL, 'light', NOW(), NOW()),
(4,  NULL, NULL, 'Ilustradora y diseñadora UX/UI. Comparto mis procesos creativos.', 'https://sofia.art', 'Lima', 'female', 'PE', '1994-11-02', 'Arte todos los días.', NULL, NULL, 'dark', NOW(), NOW()),
(5,  NULL, NULL, 'Gamer de corazón. FPS y RPG por igual.', NULL, 'Mexico City', 'male', 'MX', '1998-06-15', 'GG.', NULL, NULL, 'dark', NOW(), NOW()),
(6,  NULL, NULL, 'Divulgadora científica. Astrofísica amateur.', 'https://ana.science', 'Santiago', 'female', 'CL', '1991-09-30', NULL, NULL, NULL, 'light', NOW(), NOW()),
(7,  NULL, NULL, 'Freelance web. HTML, CSS y un poco de magia.', NULL, 'Bogotá', 'male', 'CO', '1996-02-18', NULL, NULL, NULL, 'light', NOW(), NOW()),
(8,  NULL, NULL, 'Moderadora del foro. Aquí para mantener el orden.', NULL, 'Valencia', 'female', 'ES', '1989-12-05', 'Be kind.', NULL, NULL, 'dark', NOW(), NOW()),
(9,  NULL, NULL, 'Coleccionista de juegos retro y VIP de la comunidad.', NULL, 'Buenos Aires', 'male', 'AR', '1993-07-21', NULL, NULL, NULL, 'dark', NOW(), NOW()),
(10, NULL, NULL, 'Soy nueva por aquí, encantada de conoceros!', NULL, 'Lisboa', 'female', 'PT', '2000-03-09', NULL, NULL, NULL, 'light', NOW(), NOW()),
(11, NULL, NULL, 'Probando la plataforma.', NULL, 'Asunción', 'male', 'PY', '2002-10-10', NULL, NULL, NULL, 'system', NOW(), NOW()),
(1,  'user_1_277965a254076870', 'user_1_de43e4488de87f81', '', 'https://linknest-dev.vercel.app', 'Buenos Aires', 'male', 'AR', '1992-12-06', 'Esta firma figurará en los posts creados!', '[]', NULL, 'dark', NOW(), NOW()),
(12, NULL, NULL, NULL, NULL, NULL, 'none', 'XX', NULL, NULL, NULL, NULL, 'system', NOW(), NOW()),
(13, NULL, NULL, NULL, NULL, NULL, 'none', 'XX', NULL, NULL, NULL, NULL, 'system', NOW(), NOW()),
(14, NULL, NULL, 'Diseñadora UX/UI. Prototipos en Figma y un poco de código.', NULL, 'Montevideo', 'female', 'UY', NULL, NULL, NULL, NULL, 'dark', NOW(), NOW()),
(15, NULL, NULL, 'Backend PHP. Fan de Symfony y de los tests automatizados.', NULL, 'Valencia', 'male', 'ES', NULL, NULL, NULL, NULL, 'dark', NOW(), NOW()),
(16, NULL, NULL, 'Frontend Vue. Me gustan las animaciones con buen gusto.', NULL, 'CDMX', 'female', 'MX', NULL, NULL, NULL, NULL, 'light', NOW(), NOW()),
(17, NULL, NULL, 'DevOps. Docker, CI/CD y mucho YAML.', NULL, 'Santiago', 'male', 'CL', NULL, NULL, NULL, NULL, 'dark', NOW(), NOW()),
(18, NULL, NULL, 'Ilustración 3D y motion graphics.', NULL, 'Lima', 'female', 'PE', NULL, NULL, NULL, NULL, 'dark', NOW(), NOW()),
(19, NULL, NULL, 'Data science con Python y pandas.', NULL, 'Bogotá', 'female', 'CO', NULL, NULL, NULL, NULL, 'light', NOW(), NOW()),
(20, NULL, NULL, 'QA. Rompo cosas para que nadie más lo haga en producción.', NULL, 'Quito', 'male', 'EC', NULL, NULL, NULL, NULL, 'dark', NOW(), NOW()),
(21, NULL, NULL, 'SEO y contenidos. Escribo para humanos primero.', NULL, 'Sevilla', 'female', 'ES', NULL, NULL, NULL, NULL, 'light', NOW(), NOW()),
(22, NULL, NULL, 'Modelado 3D con Blender y algo de Blender geometry nodes.', NULL, 'Rosario', 'male', 'AR', NULL, NULL, NULL, NULL, 'dark', NOW(), NOW()),
(23, NULL, NULL, 'Aprendiendo machine learning desde cero.', NULL, 'Guadalajara', 'female', 'MX', NULL, NULL, NULL, NULL, 'system', NOW(), NOW()),
(24, NULL, NULL, 'Seguridad web y criptografía aplicada.', NULL, 'San José', 'male', 'CR', NULL, NULL, NULL, NULL, 'dark', NOW(), NOW()),
(25, NULL, NULL, 'SRE. Observabilidad, alertas y dormir de noche.', NULL, 'Madrid', 'male', 'ES', NULL, NULL, NULL, NULL, 'dark', NOW(), NOW());

-- ------------------------------------------------------------
-- Posts
-- ------------------------------------------------------------
INSERT INTO `bigbang_posts` (`id`, `user_id`, `category_id`, `title`, `slug`, `body`, `excerpt`, `cover`, `status`, `is_sticky`, `is_locked`, `is_private`, `points`, `views_count`, `comments_count`, `favorites_count`, `shares_count`, `tags`, `meta_title`, `meta_description`, `published_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 2, 5, 'Cómo migré un proyecto legacy de PHP 7.4 a 8.3 sin romper nada', 'migrar-php-74-a-83', 'La migración a PHP 8.3 puede parecer intimidante, pero con un plan paso a paso es totalmente viable. En este post comparto la estrategia que usé: primero actualicé las dependencias, luego ejecuté el analizador estático, y finalmente corregí los warnings de compatibilidad uno por uno. El resultado: 40% menos de uso de memoria y tiempos de respuesta más rápidos.', 'Estrategia práctica para migrar de PHP 7.4 a 8.3 sin downtime.', NULL, 'published', 1, 0, 0, 142, 1820, 8, 23, 12, 'php,migracion,backend', 'Migrar PHP 7.4 a 8.3', 'Guía completa de migración.', UNIX_TIMESTAMP() - 86400*40, UNIX_TIMESTAMP() - 86400*40, UNIX_TIMESTAMP() - 86400*38, NULL),
(2, 3, 6, 'Patrones de diseño que uso todos los días en PHP', 'patrones-diseno-php', 'Los patrones de diseño no son bala de plata, pero algunos como Repository, Factory y Strategy simplifican muchísimo el mantenimiento. Aquí explico cuándo aplicarlos y cuándo NO hacerlo.', 'Repository, Factory y Strategy explicados con ejemplos.', NULL, 'published', 0, 0, 0, 98, 1340, 5, 15, 7, 'php,diseno,patrones', NULL, NULL, UNIX_TIMESTAMP() - 86400*35, UNIX_TIMESTAMP() - 86400*35, UNIX_TIMESTAMP() - 86400*34, NULL),
(3, 5, 2, 'Mi top 10 juegos de la década', 'top-10-juegos-decada', 'Después de mucho jugar y debatir con la comunidad, aquí está mi lista definitiva de los mejores juegos de los últimos 10 años. ¿Están de acuerdo?', 'Lista personal de los mejores juegos 2015-2025.', NULL, 'published', 0, 0, 0, 210, 3200, 14, 31, 45, 'gaming,top,opinion', NULL, NULL, UNIX_TIMESTAMP() - 86400*30, UNIX_TIMESTAMP() - 86400*30, UNIX_TIMESTAMP() - 86400*28, NULL),
(4, 4, 4, 'Proceso de ilustración digital: del boceto al color', 'proceso-ilustracion-digital', 'Comparto mi workflow completo en Procreate: thumbnails, línea, color plano, sombreado y luces. Incluyo capturas de cada etapa.', 'Cómo creo una ilustración digital paso a paso.', NULL, 'published', 0, 0, 0, 175, 2100, 9, 40, 18, 'arte,diseno,procreate', NULL, NULL, UNIX_TIMESTAMP() - 86400*25, UNIX_TIMESTAMP() - 86400*25, UNIX_TIMESTAMP() - 86400*24, NULL),
(5, 6, 3, 'El agujero negro más cercano y lo que podemos aprender', 'agujero-negro-cercano', 'Sagittarius A* está a 26000 años luz. Con los nuevos telescopios podemos estudiar su disco de acreción con un detalle impresionante. Esto es lo que significa para la astrofísica.', 'Descubrimientos recientes sobre agujeros negros.', NULL, 'published', 0, 0, 0, 130, 1650, 6, 22, 15, 'ciencia,astro,fisica', NULL, NULL, UNIX_TIMESTAMP() - 86400*20, UNIX_TIMESTAMP() - 86400*20, UNIX_TIMESTAMP() - 86400*19, NULL),
(6, 7, 5, 'CSS moderno: container queries en producción', 'css-container-queries', 'Las container queries cambian la forma en que hacemos componentes responsivos. Ya tienen soporte en todos los navegadores modernos. Aquí un ejemplo real.', 'Responsive basado en el contenedor, no en el viewport.', NULL, 'published', 0, 0, 0, 88, 980, 4, 12, 6, 'css,frontend,web', NULL, NULL, UNIX_TIMESTAMP() - 86400*15, UNIX_TIMESTAMP() - 86400*15, UNIX_TIMESTAMP() - 86400*14, NULL),
(7, 8, 2, 'Guía de etiqueta en foros: cómo hacer buenas preguntas', 'guia-etiqueta-foros', 'Como moderadora veo las mismas preguntas mal formuladas una y otra vez. Un post con título claro, contexto y código mínimo recibe ayuda 10x más rápido.', 'Mejora tus preguntas y obtén mejores respuestas.', NULL, 'published', 0, 0, 0, 156, 2400, 11, 19, 9, 'comunidad,foros,ayuda', NULL, NULL, UNIX_TIMESTAMP() - 86400*12, UNIX_TIMESTAMP() - 86400*12, UNIX_TIMESTAMP() - 86400*11, NULL),
(8, 9, 2, 'Review: consola retro de edición limitada', 'review-consola-retro', 'La compré por curiosidad y la verdad superó mis expectativas. Emulación sólida, construcción premium y catálogo enorme. Mi nueva favorita del escritorio.', 'Análisis de una consola retro premium.', NULL, 'published', 0, 0, 0, 64, 870, 3, 9, 5, 'gaming,review,retro', NULL, NULL, UNIX_TIMESTAMP() - 86400*8, UNIX_TIMESTAMP() - 86400*8, UNIX_TIMESTAMP() - 86400*7, NULL),
(9, 2, 7, 'TypeScript en proyectos pequeños: ¿vale la pena?', 'typescript-proyectos-pequenos', 'Mi postura: sí, pero con moderación. El tipado te salva de bugs tontos incluso en scripts de 200 líneas. Aquí muestro cómo configurarlo sin fricción.', 'Cuándo usar TS fuera de frameworks grandes.', NULL, 'published', 0, 0, 0, 73, 1120, 5, 11, 4, 'typescript,javascript,dev', NULL, NULL, UNIX_TIMESTAMP() - 86400*6, UNIX_TIMESTAMP() - 86400*6, UNIX_TIMESTAMP() - 86400*5, NULL),
(10, 4, 4, 'Paletas de color para UI que no duelan a la vista', 'paletas-ui-agradables', 'Evité los contrastes extremos y probé esquemas basados en OKLCH. El resultado es mucho más cómodo en sesiones largas. Comparto 5 paletas listas para usar.', 'Diseño de paletas accesibles y cómodas.', NULL, 'published', 0, 0, 0, 119, 1500, 7, 26, 11, 'diseno,ui,color', NULL, NULL, UNIX_TIMESTAMP() - 86400*4, UNIX_TIMESTAMP() - 86400*4, UNIX_TIMESTAMP() - 86400*3, NULL),
(11, 1, 1, 'Bienvenidos a BigBang: reglas y presentación', 'bienvenidos-bigbang', 'Este es el post de bienvenida oficial. Léanse las normas de la comunidad y preséntense en los comentarios. ¡Estamos felices de tenerles!', 'Post oficial de bienvenida e introducción.', NULL, 'published', 1, 0, 0, 320, 5400, 18, 5, 30, 'bienvenida,reglas,comunidad', NULL, NULL, UNIX_TIMESTAMP() - 86400*110, UNIX_TIMESTAMP() - 86400*110, UNIX_TIMESTAMP() - 86400*2, NULL),
(12, 3, 6, 'Errores comunes con PDO y prepared statements', 'errores-pdo-prepared', 'He visto filtraciones por concatenar SQL. Este post repasa cómo usar PDO correctamente, el modo de error y por qué ESCAPE nunca es suficiente.', 'Seguridad y PDO hecho bien.', NULL, 'published', 0, 0, 0, 102, 1290, 6, 17, 8, 'php,seguridad,pdo', NULL, NULL, UNIX_TIMESTAMP() - 86400*3, UNIX_TIMESTAMP() - 86400*3, UNIX_TIMESTAMP() - 86400*2, NULL),
(13, 6, 3, 'CRISPR y la edición genética explicada simple', 'crispr-explicado', 'La edición genética suena de ciencia ficción pero ya es clínica. Resumo qué es CRISPR, cómo funciona y los debates éticos actuales.', 'Introducción accesible a CRISPR.', NULL, 'published', 0, 0, 0, 95, 1180, 4, 14, 10, 'ciencia,biologia,genetica', NULL, NULL, UNIX_TIMESTAMP() - 86400*2, UNIX_TIMESTAMP() - 86400*2, UNIX_TIMESTAMP() - 86400*1, NULL),
(14, 5, 2, 'Configuración de mi setup gaming 2025', 'setup-gaming-2025', 'Comparto mi escritorio: monitor 1440p 180Hz, teclado mecánico, y la silla que por fin me salvó la espalda. Detalles y fotos en los comentarios.', 'Mi setup de gaming yProductividad.', NULL, 'published', 0, 0, 0, 67, 940, 3, 8, 6, 'gaming,setup,hardware', NULL, NULL, UNIX_TIMESTAMP() - 86400*1, UNIX_TIMESTAMP() - 86400*1, UNIX_TIMESTAMP(), NULL),
(15, 10, 1, 'Hola a todos, soy nueva!', 'hola-soy-nueva', 'Acabo de unirme y quiero presentarme. Me encanta la tecnología y el arte. Espero aprender mucho de la comunidad :)', 'Mi primera publicación de presentación.', NULL, 'published', 0, 0, 0, 12, 210, 2, 1, 1, 'presentacion,nueva', NULL, NULL, UNIX_TIMESTAMP() - 3600, UNIX_TIMESTAMP() - 3600, UNIX_TIMESTAMP(), NULL);

-- Actualizar posts_count de usuarios
UPDATE `bigbang_members` m SET m.`posts_count` = (SELECT COUNT(*) FROM `bigbang_posts` p WHERE p.`user_id` = m.`id`);

-- ------------------------------------------------------------
-- Comentarios (con respuestas anidadas vía parent_id)
-- ------------------------------------------------------------
INSERT INTO `bigbang_comments` (`id`, `post_id`, `user_id`, `parent_id`, `body`, `status`, `points`, `created_at`, `updated_at`, `deleted_at`) VALUES
-- Post 11 (bienvenida)
(1, 11, 2,  NULL, 'Hola! Encantada de estar aquí, el sitio se ve genial.', 'approved', 14, UNIX_TIMESTAMP() - 86400*100, UNIX_TIMESTAMP() - 86400*100, NULL),
(2, 11, 5,  NULL, 'Buenísimo el proyecto, ojalá crezca mucho.', 'approved', 9, UNIX_TIMESTAMP() - 86400*99, UNIX_TIMESTAMP() - 86400*99, NULL),
(3, 11, 2,  1,    'Gracias Diego! Cuenta conmigo para el contenido de dev.', 'approved', 6, UNIX_TIMESTAMP() - 86400*98, UNIX_TIMESTAMP() - 86400*98, NULL),
(4, 11, 10, NULL, 'Soy nueva también, un saludo a todos <3', 'approved', 11, UNIX_TIMESTAMP() - 86400*2, UNIX_TIMESTAMP() - 86400*2, NULL),
-- Post 1 (migración PHP)
(5, 1, 3,  NULL, 'Gran post Lucía. Nosotros hicimos algo similar pero con Rector y ahorró semanas.', 'approved', 22, UNIX_TIMESTAMP() - 86400*39, UNIX_TIMESTAMP() - 86400*39, NULL),
(6, 1, 7,  NULL, '¿Tuviste problemas con las extensiones deprecated?', 'approved', 8, UNIX_TIMESTAMP() - 86400*38, UNIX_TIMESTAMP() - 86400*38, NULL),
(7, 1, 2,  6,    'Sí, principalmente con each() y la nueva firma de implode(). Lo detallo en la doc enlazada.', 'approved', 15, UNIX_TIMESTAMP() - 86400*37, UNIX_TIMESTAMP() - 86400*37, NULL),
(8, 1, 3,  7,    'Perfecto, justo lo que necesitaba. Gracias!', 'approved', 5, UNIX_TIMESTAMP() - 86400*36, UNIX_TIMESTAMP() - 86400*36, NULL),
-- Post 3 (top juegos)
(9, 3, 9,  NULL, 'Buenísima lista, aunque yo pondría otro RPG en el top 3 jajaja.', 'approved', 18, UNIX_TIMESTAMP() - 86400*29, UNIX_TIMESTAMP() - 86400*29, NULL),
(10, 3, 5, 9,    'Jaja sí, el top 3 siempre es polémico. ¿Cuál agregarías?', 'approved', 7, UNIX_TIMESTAMP() - 86400*28, UNIX_TIMESTAMP() - 86400*28, NULL),
(11, 3, 9, 10,   'El clásico de turnos, ese que todos amamos.', 'approved', 4, UNIX_TIMESTAMP() - 86400*27, UNIX_TIMESTAMP() - 86400*27, NULL),
(12, 3, 4,  NULL, 'No juego pero leí el post completo, muy entretenido.', 'approved', 6, UNIX_TIMESTAMP() - 86400*26, UNIX_TIMESTAMP() - 86400*26, NULL),
-- Post 4 (ilustración)
(13, 4, 6,  NULL, 'Tus procesos son súper claros, gracias por compartir!', 'approved', 13, UNIX_TIMESTAMP() - 86400*24, UNIX_TIMESTAMP() - 86400*24, NULL),
(14, 4, 4, 13,   'De nada Ana, pronto subo un timelapse.', 'approved', 5, UNIX_TIMESTAMP() - 86400*23, UNIX_TIMESTAMP() - 86400*23, NULL),
-- Post 7 (etiqueta foros)
(15, 7, 3,  NULL, 'Ojalá todos lean esto antes de postear jaja.', 'approved', 17, UNIX_TIMESTAMP() - 86400*11, UNIX_TIMESTAMP() - 86400*11, NULL),
(16, 7, 11, NULL, 'Buena guía, la voy a guardar.', 'approved', 3, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*10, NULL),
-- Post 12 (PDO)
(17, 12, 7, NULL, 'Justo ayer tuve un bug por concatenar, este post me salvó.', 'approved', 11, UNIX_TIMESTAMP() - 86400*2, UNIX_TIMESTAMP() - 86400*2, NULL),
(18, 12, 3, 17,  'Me alegra que sirva Pablo!', 'approved', 4, UNIX_TIMESTAMP() - 86400*1, UNIX_TIMESTAMP() - 86400*1, NULL),
-- Post 15 (hola nueva)
(19, 15, 8, NULL, 'Bienvenida Nora! Cualquier duda pregunta sin miedo.', 'approved', 8, UNIX_TIMESTAMP() - 3000, UNIX_TIMESTAMP() - 3000, NULL),
(20, 15, 1, NULL, 'Bienvenida a la comunidad :)', 'approved', 10, UNIX_TIMESTAMP() - 2400, UNIX_TIMESTAMP() - 2400, NULL),
-- Un comentario pendiente de moderación para probar el panel
(21, 1, 11, NULL, 'Primer comentario de prueba, pendiente de aprobación.', 'pending', 0, UNIX_TIMESTAMP() - 1200, UNIX_TIMESTAMP() - 1200, NULL),
-- Comentarios recientes de Miguel92 (sidebar del perfil)
(22, 1,  1, NULL, 'Gracias por compartir la estrategia, nosotros vamos a arrancar la nuestra la próxima semana. ¿Recomendarían Rector para el salto?', 'approved', 5, UNIX_TIMESTAMP() - 3600*30, UNIX_TIMESTAMP() - 3600*30, NULL),
(23, 3,  1, NULL, 'Buena lista! Yo agregaría un indie al top 5, este año salieron joyas que nadie está jugando.', 'approved', 3, UNIX_TIMESTAMP() - 3600*22, UNIX_TIMESTAMP() - 3600*22, NULL),
(24, 5,  1, NULL, 'Excelente resumen. Impresionante lo que se logra con los nuevos telescopios cada año.', 'approved', 4, UNIX_TIMESTAMP() - 3600*15, UNIX_TIMESTAMP() - 3600*15, NULL),
(25, 9,  1, NULL, 'Totalmente de acuerdo: TS en proyectos chicos vale la pena solo si el equipo ya lo conoce, sino es fricción gratis.', 'approved', 2, UNIX_TIMESTAMP() - 3600*8, UNIX_TIMESTAMP() - 3600*8, NULL),
(26, 13, 1, NULL, 'Gran post, justo lo que necesitaba para explicárselo a mi familia sin usar palabras raras.', 'approved', 1, UNIX_TIMESTAMP() - 3600*3, UNIX_TIMESTAMP() - 3600*3, NULL);

-- Actualizar comments_count de usuarios y posts
UPDATE `bigbang_members` m SET m.`comments_count` = (SELECT COUNT(*) FROM `bigbang_comments` c WHERE c.`user_id` = m.`id` AND c.`status` = 'approved');
UPDATE `bigbang_posts` p SET p.`comments_count` = (SELECT COUNT(*) FROM `bigbang_comments` c WHERE c.`post_id` = p.`id` AND c.`status` = 'approved');

-- ------------------------------------------------------------
-- Votos (posts y comentarios)
-- ------------------------------------------------------------
INSERT INTO `bigbang_votes` (`user_id`, `target_id`, `target_type`, `points`, `created_at`) VALUES
(3, 1, 'post', 1, UNIX_TIMESTAMP() - 86400*39),
(5, 1, 'post', 1, UNIX_TIMESTAMP() - 86400*38),
(7, 1, 'post', 1, UNIX_TIMESTAMP() - 86400*37),
(9, 1, 'post', 1, UNIX_TIMESTAMP() - 86400*36),
(2, 3, 'post', 1, UNIX_TIMESTAMP() - 86400*29),
(4, 3, 'post', 1, UNIX_TIMESTAMP() - 86400*28),
(6, 3, 'post', 1, UNIX_TIMESTAMP() - 86400*27),
(8, 3, 'post', 1, UNIX_TIMESTAMP() - 86400*26),
(10, 11, 'post', 1, UNIX_TIMESTAMP() - 86400*2),
(1, 11, 'post', 1, UNIX_TIMESTAMP() - 86400*1),
(3, 5, 'comment', 1, UNIX_TIMESTAMP() - 86400*39),
(7, 6, 'comment', 1, UNIX_TIMESTAMP() - 86400*38),
(2, 7, 'comment', 1, UNIX_TIMESTAMP() - 86400*37),
(9, 9, 'comment', 1, UNIX_TIMESTAMP() - 86400*29),
(5, 10, 'comment', 1, UNIX_TIMESTAMP() - 86400*28),
(6, 13, 'comment', 1, UNIX_TIMESTAMP() - 86400*24),
(3, 15, 'comment', 1, UNIX_TIMESTAMP() - 86400*11),
(8, 19, 'comment', 1, UNIX_TIMESTAMP() - 3000),
(1, 20, 'comment', 1, UNIX_TIMESTAMP() - 2400);

-- ------------------------------------------------------------
-- Favoritos
-- ------------------------------------------------------------
INSERT INTO `bigbang_favorites` (`user_id`, `post_id`, `created_at`) VALUES
(5, 1, UNIX_TIMESTAMP() - 86400*38),
(7, 1, UNIX_TIMESTAMP() - 86400*37),
(3, 3, UNIX_TIMESTAMP() - 86400*28),
(4, 3, UNIX_TIMESTAMP() - 86400*27),
(2, 7, UNIX_TIMESTAMP() - 86400*11),
(10, 11, UNIX_TIMESTAMP() - 86400*2),
(9, 4, UNIX_TIMESTAMP() - 86400*24),
(6, 5, UNIX_TIMESTAMP() - 86400*19),
(1, 11, UNIX_TIMESTAMP() - 86400*100),
(8, 12, UNIX_TIMESTAMP() - 86400*2);

-- ------------------------------------------------------------
-- Follows (usuarios siguiendo a usuarios y posts)
-- ------------------------------------------------------------
INSERT INTO `bigbang_follows` (`user_id`, `target_id`, `type`, `created_at`) VALUES
-- Seguidores de Miguel92 (1): 20 en total
(10, 1, 'user', UNIX_TIMESTAMP() - 86400*3),
(11, 1, 'user', UNIX_TIMESTAMP() - 86400*1),
(2,  1, 'user', UNIX_TIMESTAMP() - 86400*25),
(3,  1, 'user', UNIX_TIMESTAMP() - 86400*24),
(4,  1, 'user', UNIX_TIMESTAMP() - 86400*22),
(5,  1, 'user', UNIX_TIMESTAMP() - 86400*20),
(6,  1, 'user', UNIX_TIMESTAMP() - 86400*18),
(7,  1, 'user', UNIX_TIMESTAMP() - 86400*16),
(8,  1, 'user', UNIX_TIMESTAMP() - 86400*14),
(9,  1, 'user', UNIX_TIMESTAMP() - 86400*12),
(12, 1, 'user', UNIX_TIMESTAMP() - 86400*9),
(13, 1, 'user', UNIX_TIMESTAMP() - 86400*7),
(14, 1, 'user', UNIX_TIMESTAMP() - 86400*6),
(15, 1, 'user', UNIX_TIMESTAMP() - 86400*5),
(16, 1, 'user', UNIX_TIMESTAMP() - 86400*5),
(17, 1, 'user', UNIX_TIMESTAMP() - 86400*4),
(18, 1, 'user', UNIX_TIMESTAMP() - 86400*3),
(19, 1, 'user', UNIX_TIMESTAMP() - 86400*3),
(20, 1, 'user', UNIX_TIMESTAMP() - 86400*2),
(21, 1, 'user', UNIX_TIMESTAMP() - 86400*1),
-- A quién sigue Miguel92 (1): 16 en total
(1, 2,  'user', UNIX_TIMESTAMP() - 86400*30),
(1, 3,  'user', UNIX_TIMESTAMP() - 86400*29),
(1, 4,  'user', UNIX_TIMESTAMP() - 86400*26),
(1, 5,  'user', UNIX_TIMESTAMP() - 86400*24),
(1, 6,  'user', UNIX_TIMESTAMP() - 86400*22),
(1, 7,  'user', UNIX_TIMESTAMP() - 86400*20),
(1, 8,  'user', UNIX_TIMESTAMP() - 86400*18),
(1, 9,  'user', UNIX_TIMESTAMP() - 86400*16),
(1, 10, 'user', UNIX_TIMESTAMP() - 86400*14),
(1, 11, 'user', UNIX_TIMESTAMP() - 86400*12),
(1, 14, 'user', UNIX_TIMESTAMP() - 86400*10),
(1, 15, 'user', UNIX_TIMESTAMP() - 86400*8),
(1, 16, 'user', UNIX_TIMESTAMP() - 86400*7),
(1, 17, 'user', UNIX_TIMESTAMP() - 86400*6),
(1, 18, 'user', UNIX_TIMESTAMP() - 86400*5),
(1, 19, 'user', UNIX_TIMESTAMP() - 86400*4),
-- Follows entre el resto de usuarios demo
(3, 2, 'user', UNIX_TIMESTAMP() - 86400*70),
(5, 2, 'user', UNIX_TIMESTAMP() - 86400*60),
(7, 2, 'user', UNIX_TIMESTAMP() - 86400*40),
(4, 2, 'user', UNIX_TIMESTAMP() - 86400*30),
(6, 4, 'user', UNIX_TIMESTAMP() - 86400*20),
(9, 5, 'user', UNIX_TIMESTAMP() - 86400*50),
-- Follows de posts
(2, 1, 'post', UNIX_TIMESTAMP() - 86400*39),
(5, 3, 'post', UNIX_TIMESTAMP() - 86400*28),
(4, 11, 'post', UNIX_TIMESTAMP() - 86400*100),
(8, 7, 'post', UNIX_TIMESTAMP() - 86400*11);

-- ------------------------------------------------------------
-- Notificaciones
-- ------------------------------------------------------------
INSERT INTO `bigbang_notifications` (`user_id`, `from_user_id`, `type`, `target_id`, `target_type`, `data`, `is_read`, `created_at`) VALUES
(2, 3, 'comment_reply', 7, 'comment', '{"post_id":1}', 0, UNIX_TIMESTAMP() - 86400*37),
(2, 5, 'vote', 1, 'post', '{"points":1}', 1, UNIX_TIMESTAMP() - 86400*38),
(2, 7, 'vote', 1, 'post', '{"points":1}', 1, UNIX_TIMESTAMP() - 86400*37),
(1, 10, 'comment', 15, 'post', '{"comment_id":4}', 0, UNIX_TIMESTAMP() - 86400*2),
(1, 11, 'comment', 21, 'post', '{"comment_id":21}', 0, UNIX_TIMESTAMP() - 1200),
(3, 2, 'comment_reply', 8, 'comment', '{"post_id":1}', 1, UNIX_TIMESTAMP() - 86400*36),
(4, 6, 'comment', 13, 'post', '{"comment_id":13}', 1, UNIX_TIMESTAMP() - 86400*24),
(5, 9, 'comment_reply', 10, 'comment', '{"post_id":3}', 1, UNIX_TIMESTAMP() - 86400*28),
(8, 5, 'comment', 19, 'post', '{"comment_id":19}', 1, UNIX_TIMESTAMP() - 3000),
(1, 2, 'comment', 20, 'post', '{"comment_id":20}', 1, UNIX_TIMESTAMP() - 2400);

-- ------------------------------------------------------------
-- Conversaciones y mensajes privados
-- ------------------------------------------------------------
INSERT INTO `bigbang_conversations` (`id`, `subject`, `last_message_at`, `created_at`) VALUES
(1, 'Duda sobre la migración', UNIX_TIMESTAMP() - 86400*36, UNIX_TIMESTAMP() - 86400*39),
(2, 'Colaboración en diseño', UNIX_TIMESTAMP() - 86400*23, UNIX_TIMESTAMP() - 86400*26),
(3, NULL, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*11);

INSERT INTO `bigbang_conversation_participants` (`conversation_id`, `user_id`, `last_read_at`, `is_deleted`) VALUES
(1, 2, UNIX_TIMESTAMP() - 86400*36, 0),
(1, 3, UNIX_TIMESTAMP() - 86400*35, 0),
(2, 4, UNIX_TIMESTAMP() - 86400*23, 0),
(2, 6, UNIX_TIMESTAMP() - 86400*24, 0),
(3, 8, UNIX_TIMESTAMP() - 86400*10, 0),
(3, 11, UNIX_TIMESTAMP() - 86400*11, 0);

INSERT INTO `bigbang_messages` (`conversation_id`, `user_id`, `body`, `is_deleted`, `created_at`) VALUES
(1, 3, 'Lucía, leí tu post de migración. ¿Usaste Rector o lo hiciste manual?', 0, UNIX_TIMESTAMP() - 86400*39),
(1, 2, 'Manual en la primera pasada, luego Rector para limpiar. Te paso el script.', 0, UNIX_TIMESTAMP() - 86400*38),
(1, 3, '¡Genial, mil gracias!', 0, UNIX_TIMESTAMP() - 86400*36),
(2, 6, 'Sofi, me encantó tu ilustración. ¿Haces encargos?', 0, UNIX_TIMESTAMP() - 86400*26),
(2, 4, '¡Sí! Escríbeme por DM y coordinamos.', 0, UNIX_TIMESTAMP() - 86400*23),
(3, 11, 'Hola Elena, soy nuevo y no sé dónde postear mi presentación.', 0, UNIX_TIMESTAMP() - 86400*11),
(3, 8, 'Hola Iván, justo en la categoría "Tecnología" o en el post de bienvenida :)', 0, UNIX_TIMESTAMP() - 86400*10);

-- ------------------------------------------------------------
-- Ítems del menú (menu_items)
-- ------------------------------------------------------------
INSERT INTO `bigbang_menu_items` (`label`, `url`, `icon`, `position`, `visibility`, `min_rank_id`, `is_active`) VALUES
('Inicio', '/', 'home', 0, 'public', NULL, 1),
('Posts', '/posts', 'file-text', 1, 'public', NULL, 1),
('Fotos', '/fotos', 'image', 2, 'registered', NULL, 1),
('VIP', '/vip', 'star', 3, 'rank', 10, 1),
('Admin', '/admin', 'shield', 4, 'admin', NULL, 1);

SET FOREIGN_KEY_CHECKS = 1;
