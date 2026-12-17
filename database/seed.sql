-- ETK Equipamentos — Seed Inicial do Catálogo
-- Importar no phpMyAdmin APÓS executar schema.sql
-- Nota: Nenhum usuário administrativo com senha padrão é inserido aqui por segurança.
-- Crie o primeiro admin usando `cli/create-admin.php` ou conforme instruções em `DEPLOY_GODADDY.md`.

SET NAMES utf8mb4;

INSERT INTO `categories` (`id`, `slug`, `name`, `description`, `tech_fields_json`, `active`, `sort_order`) VALUES
('cat-fritadeiras', 'fritadeiras', 'Fritadeiras', 'Fritadeiras profissionais abertas de alta recuperação térmica, filtragem integrada e construção em aço inox.', '["Modelo/Referência","Parágrafo sobre o produto","Peso","Peso embalado","Dimensões","Dimensões embalado","Capacidade de Óleo","Potência / Conexão Elétrica","Espaçamentos Requeridos","Certificações"]', 1, 1),
('cat-gelo', 'maquinas-de-gelo', 'Máquinas de Gelo', 'Produção contínua de gelo em cubos cristalinos com gabinete em aço inoxidável 304 e alta eficiência.', '["Modelo/Referência","Parágrafo sobre o produto","Peso","Peso embalado","Dimensões","Dimensões embalado","Capacidade de Produção / Armazenagem","Potência / Gás Refrigerante","Aplicação","Certificações"]', 1, 2),
('cat-lava-loucas', 'lava-loucas', 'Lava-Louças', 'Higienização rápida e padronizada em aço inoxidável SUS304 para restaurantes, hotéis, bares e cozinhas.', '["Modelo/Referência","Parágrafo sobre o produto","Peso","Peso embalado","Dimensões","Dimensões embalado"]', 1, 3),
('cat-fornos', 'fornos-combinados', 'Fornos Combinados', 'Controle preciso de calor seco, vapor e umidade para assados, regeneração e alta produtividade.', '["Modelo/Referência","Parágrafo sobre o produto","Peso","Peso embalado","Dimensões","Dimensões embalado"]', 1, 4),
('cat-refrigeracao', 'refrigeracao', 'Refrigeração', 'Conservação térmica estável e robusta para insumos, bebidas e operações contínuas.', '["Modelo/Referência","Parágrafo sobre o produto","Peso","Peso embalado","Dimensões","Dimensões embalado"]', 1, 5)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `products` (`id`, `slug`, `code`, `name`, `category_id`, `active`, `badge`, `image_url`, `short_description`, `stat1_label`, `stat1_value`, `stat2_label`, `stat2_value`, `specs_json`, `tech_sheet_json`, `sort_order`) VALUES
('prod-etkf21', 'fritadeira-aberta-etkf21', 'ETKF21', 'Fritadeira Aberta ETKF21', 'cat-fritadeiras', 1, 'Destaque da Linha',
 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEhPoD0fIAStG3Wmhu-10HYQndmQcBkIjgPVudpJLpseS8x6yH1_TR3RR5ZKYTG5l4hCwqj_SVyl9W6Qm2Y2hV3e9mgJ-ZZC_d1ChQb0aH1fmeHXcaNBmTchNHRoVYziBMj3O2c2j3mjim8XqqDdHG4GidHXD20XWJ3cPjDGWwoMOFGsZGbn9_YNEW-ynx6U/s1600/magnific_magnific-apenas-a-fritadeira-com-s-1l3ae45r4r.jpg_xStMhtVjfW.png',
 'Projetada para operações de fritura em alto volume com filtragem integrada rápida, receitas programáveis e cuba em aço inox.',
 'Capacidade da Cuba', '30 Litros', 'Estrutura Principal', 'Aço Inox Heavy-Duty',
 '["Operação simples com painel de controle intuitivo e receitas programáveis","Sistema integrado de filtragem e retorno de óleo rápido e seguro","Recuperação térmica ágil para manter estabilidade durante os horários de pico","Tanques em aço inoxidável heavy-duty com sensores de limite de temperatura"]',
 '{"modelo":"ETKF21E","dimensoes":"441 x 949 x 1118 mm (LxPxH)","capacidade":"30L por cuba","pesoBruto":"128 Kg","potenciaConexao":"Potência Total: 14,2 kW • Aquecimento: 13,53 kW • Conexão: 220-240V / 380V Trifásico 60Hz","dimensoesEmbalada":"635 x 991 x 1372 mm (0,86 m³)","espacamentos":"Laterais: 102 mm • Traseiro: 102 mm • Frontal: 762 mm (para troca do filtro)","certificacoes":"CE • GAS-FIRED CULUS LISTED"}',
 1),

('prod-etkf21g', 'fritadeira-aberta-a-gas-etkf21g', 'ETKF21G', 'Fritadeira Aberta a Gás ETKF21G', 'cat-fritadeiras', 1, 'Alta Recuperação',
 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEhPoD0fIAStG3Wmhu-10HYQndmQcBkIjgPVudpJLpseS8x6yH1_TR3RR5ZKYTG5l4hCwqj_SVyl9W6Qm2Y2hV3e9mgJ-ZZC_d1ChQb0aH1fmeHXcaNBmTchNHRoVYziBMj3O2c2j3mjim8XqqDdHG4GidHXD20XWJ3cPjDGWwoMOFGsZGbn9_YNEW-ynx6U/s1600/magnific_magnific-apenas-a-fritadeira-com-s-1l3ae45r4r.jpg_xStMhtVjfW.png',
 'Versão a gás para cozinhas de alto giro com aquecimento rápido, filtragem integrada e estabilidade térmica.',
 'Capacidade da Cuba', '30 Litros', 'Alimentação', 'A Gás',
 '["Troca de calor eficiente com recuperação rápida de temperatura","Sistema de filtragem integrado sem necessidade de carrinho externo","Aço inoxidável resistente ao uso intenso diário"]',
 '{}', 2),

('prod-etkf15', 'fritadeira-profissional-etkf15', 'ETKF15', 'Fritadeira Profissional ETKF15', 'cat-fritadeiras', 1, 'Compacta',
 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEhPoD0fIAStG3Wmhu-10HYQndmQcBkIjgPVudpJLpseS8x6yH1_TR3RR5ZKYTG5l4hCwqj_SVyl9W6Qm2Y2hV3e9mgJ-ZZC_d1ChQb0aH1fmeHXcaNBmTchNHRoVYziBMj3O2c2j3mjim8XqqDdHG4GidHXD20XWJ3cPjDGWwoMOFGsZGbn9_YNEW-ynx6U/s1600/magnific_magnific-apenas-a-fritadeira-com-s-1l3ae45r4r.jpg_xStMhtVjfW.png',
 'Ideal para hamburguerias, lanchonetes e operações com espaço otimizado e alta demanda de porções.',
 'Perfil de Uso', 'Médio / Alto Giro', 'Acabamento', 'Aço Inoxidável',
 '["Controle preciso de temperatura para frituras uniformes e crocantes","Fácil higienização e acesso frontal para manutenção preventiva"]',
 '{}', 3),

('prod-etkf42', 'fritadeira-dupla-cuba-etkf42', 'ETKF42', 'Fritadeira Dupla Cuba ETKF42', 'cat-fritadeiras', 1, 'Dupla Cuba',
 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEhPoD0fIAStG3Wmhu-10HYQndmQcBkIjgPVudpJLpseS8x6yH1_TR3RR5ZKYTG5l4hCwqj_SVyl9W6Qm2Y2hV3e9mgJ-ZZC_d1ChQb0aH1fmeHXcaNBmTchNHRoVYziBMj3O2c2j3mjim8XqqDdHG4GidHXD20XWJ3cPjDGWwoMOFGsZGbn9_YNEW-ynx6U/s1600/magnific_magnific-apenas-a-fritadeira-com-s-1l3ae45r4r.jpg_xStMhtVjfW.png',
 'Duas cubas independentes para preparar diferentes itens simultaneamente sem transferência de sabor.',
 'Configuração', '2 Cubas Independentes', 'Aplicação', 'Alto Volume',
 '["Permite fritar batatas e empanados em cubas separadas","Construção reforçada em aço inox para turnos contínuos"]',
 '{}', 4),

('prod-etkf30p', 'fritadeira-com-elevador-etkf30p', 'ETKF30P', 'Fritadeira com Elevador ETKF30P', 'cat-fritadeiras', 1, 'Padronização',
 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEhPoD0fIAStG3Wmhu-10HYQndmQcBkIjgPVudpJLpseS8x6yH1_TR3RR5ZKYTG5l4hCwqj_SVyl9W6Qm2Y2hV3e9mgJ-ZZC_d1ChQb0aH1fmeHXcaNBmTchNHRoVYziBMj3O2c2j3mjim8XqqDdHG4GidHXD20XWJ3cPjDGWwoMOFGsZGbn9_YNEW-ynx6U/s1600/magnific_magnific-apenas-a-fritadeira-com-s-1l3ae45r4r.jpg_xStMhtVjfW.png',
 'Maior precisão no tempo de imersão e padronização constante em operações com alta rotatividade de equipe.',
 'Foco Operacional', 'Padronização', 'Construção', 'Aço Inox',
 '["Reduz variações de ponto entre diferentes operadores","Estrutura robusta para uso comercial contínuo"]',
 '{}', 5),

('prod-etkf18i', 'fritadeira-industrial-etkf18i', 'ETKF18I', 'Fritadeira Industrial ETKF18I', 'cat-fritadeiras', 1, 'Linha Inox',
 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEhPoD0fIAStG3Wmhu-10HYQndmQcBkIjgPVudpJLpseS8x6yH1_TR3RR5ZKYTG5l4hCwqj_SVyl9W6Qm2Y2hV3e9mgJ-ZZC_d1ChQb0aH1fmeHXcaNBmTchNHRoVYziBMj3O2c2j3mjim8XqqDdHG4GidHXD20XWJ3cPjDGWwoMOFGsZGbn9_YNEW-ynx6U/s1600/magnific_magnific-apenas-a-fritadeira-com-s-1l3ae45r4r.jpg_xStMhtVjfW.png',
 'Desempenho consistente para restaurantes, dark kitchens e bares com fluxo intenso de pedidos.',
 'Indicação', 'Restaurantes & Bares', 'Gabinete', 'Aço Inox',
 '["Estabilidade térmica durante horários de pico","Manutenção simplificada e alta durabilidade"]',
 '{}', 6),

('prod-etkg700', 'maquina-de-gelo-modular-etkg700', 'ETKG700', 'Máquina de Gelo Modular ETKG700', 'cat-gelo', 1, 'Modular',
 'https://placehold.co/600x500/F8F9FA/111827?text=MAQUINA+DE+GELO%0AETKG700',
 'Cubos de gelo cristalinos e de lenta fusão, com corpo em aço inoxidável 304 e cantos arredondados para fácil sanitização.',
 'Material', 'Aço Inox 304', 'Formato do Gelo', 'Cubos Cristalinos',
 '["Corpo em aço inoxidável 304 de qualidade alimentar","Bordas internas e cantos arredondados que facilitam a limpeza e sanitização","Ventilador de baixo ruído e isolamento térmico eficiente","Filtro de ar de fácil remoção para proteção do condensador"]',
 '{"modelo":"ETKG700 - ETKG1000","dimensoes":"1.225 x 935 x 1.985 mm (LxPxH)","capacidade":"Produção até 700 kg/dia • Armazenagem: 315 ou 600 litros","pesoBruto":"135 Kg","potenciaConexao":"380V 60Hz Trifásico / 4,5 kW • Gás refrigerante: R404","dimensoesEmbalada":"Consulte dimensões de embalagem modular","espacamentos":"Filtro de ar exposto de fácil remoção e componentes desmontáveis sem ferramentas","certificacoes":"CE • Certificação de Contato Alimentar • ISO 9001"}',
 1),

('prod-etkg1000', 'maquina-de-gelo-modular-etkg1000', 'ETKG1000', 'Máquina de Gelo Modular ETKG1000', 'cat-gelo', 1, 'Grande Capacidade',
 'https://placehold.co/600x500/F8F9FA/111827?text=MAQUINA+DE+GELO%0AETKG1000',
 'Alta capacidade de produção de gelo cristalino para redes, casas de shows, hotéis e operações de grande porte.',
 'Material', 'Aço Inox 304', 'Isolamento', 'Alta Eficiência',
 '["Produção contínua com cubos densos que demoram mais para derreter","Estrutura em aço inox 304 e fácil acesso ao filtro de ar"]',
 '{}', 2),

('prod-etkg350', 'maquina-de-gelo-em-cubos-etkg350', 'ETKG350', 'Máquina de Gelo em Cubos ETKG350', 'cat-gelo', 1, 'Bares & Cafés',
 'https://placehold.co/600x500/F8F9FA/111827?text=MAQUINA+DE+GELO%0AETKG350',
 'Compacta e silenciosa para bares, cafeterias, restaurantes e operações com espaço reduzido.',
 'Ruído', 'Baixo Ruído', 'Higiene', 'Cantos Arredondados',
 '["Gelo cristalino de alta apresentação para drinks e bebidas","Camada de espuma isolante para menor perda térmica"]',
 '{}', 3),

('prod-etkg500', 'maquina-de-gelo-modular-etkg500', 'ETKG500', 'Máquina de Gelo Modular ETKG500', 'cat-gelo', 1, 'Versátil',
 'https://placehold.co/600x500/F8F9FA/111827?text=MAQUINA+DE+GELO%0AETKG500',
 'Equilíbrio entre tamanho compacto e excelente autonomia diária de gelo em cubos.',
 'Material', 'Aço Inox 304', 'Manutenção', 'Filtro Removível',
 '["Construção alimentar durável e fácil sanitização","Projetada para uso contínuo em estabelecimentos comerciais"]',
 '{}', 4),

('prod-etkg1200', 'maquina-de-gelo-industrial-etkg1200', 'ETKG1200', 'Máquina de Gelo Industrial ETKG1200', 'cat-gelo', 1, 'Alta Demanda',
 'https://placehold.co/600x500/F8F9FA/111827?text=MAQUINA+DE+GELO%0AETKG1200',
 'Indicada para operações de altíssimo volume que exigem fornecimento constante de gelo cristalino.',
 'Material', 'Aço Inox 304', 'Linha', 'Modular ETK',
 '["Alta resistência mecânica e térmica","Sanitização prática e operação confiável"]',
 '{}', 5),

('prod-etkl50', 'lava-loucas-de-bancada-etkl50', 'ETKL50', 'Lava-Louças de Bancada ETKL50', 'cat-lava-loucas', 1, 'Bancada',
 'https://placehold.co/600x500/F8F9FA/111827?text=LAVA-LOUCAS%0AETKL50',
 'Corpo em aço inoxidável SUS304, braço de pulverização 360° e ciclos ajustáveis de 60s, 90s e 120s.',
 'Material', 'Aço Inox SUS304', 'Ciclos', '60s / 90s / 120s',
 '["Material em aço inoxidável SUS304 resistente e durável","Braço de pulverização com limpeza 360° sem ângulo morto","Tempos de lavagem ajustáveis em 60s, 90s ou 120s e painel eletrônico intuitivo"]',
 '{}', 1),

('prod-etkl60', 'lava-loucas-de-bancada-etkl60', 'ETKL60', 'Lava-Louças de Bancada ETKL60', 'cat-lava-loucas', 1, 'Alta Vazão',
 'https://placehold.co/600x500/F8F9FA/111827?text=LAVA-LOUCAS%0AETKL60',
 'Higienização em alta temperatura com painel sensível ao toque LCD, entrada automática e segurança na abertura da porta.',
 'Comando', 'Touch LCD Impermeável', 'Segurança', 'Para ao Abrir Porta',
 '["Sistema operacional com tela sensível ao toque LCD à prova d’água","Entrada automática de água, controle de nível e esterilização em alta temperatura","Interrupção automática do ciclo ao abrir a porta"]',
 '{}', 2),

('prod-etkl80', 'lava-loucas-profissional-etkl80', 'ETKL80', 'Lava-Louças Profissional ETKL80', 'cat-lava-loucas', 1, 'Restaurantes',
 'https://placehold.co/600x500/F8F9FA/111827?text=LAVA-LOUCAS%0AETKL80',
 'Agilidade e padrão sanitário elevado para pratos, copos e utensílios em cozinhas comerciais movimentadas.',
 'Corpo', 'Aço Inox SUS304', 'Lavagem', '360° Uniforme',
 '["Tanque interno de fácil limpeza e cestos resistentes","Economia de tempo e padronização na higienização diária"]',
 '{}', 3),

('prod-etkfc10', 'forno-combinado-profissional-etkfc10', 'ETKFC10', 'Forno Combinado Profissional ETKFC10', 'cat-fornos', 1, 'Vapor & Calor',
 'https://placehold.co/600x500/F8F9FA/111827?text=FORNO+COMBINADO%0AETKFC10',
 'Versatilidade para assar, gratinar, cozinhar no vapor e regenerar preparações mantendo textura e suculência.',
 'Modos de Cocção', 'Combinado / Vapor / Seco', 'Estrutura', 'Aço Inoxidável',
 '["Distribuição uniforme de calor para resultados consistentes","Ideal para restaurantes, padarias, hotéis e cozinhas industriais"]',
 '{}', 1),

('prod-etkfc06', 'forno-combinado-compacto-etkfc06', 'ETKFC06', 'Forno Combinado Compacto ETKFC06', 'cat-fornos', 1, 'Compacto',
 'https://placehold.co/600x500/F8F9FA/111827?text=FORNO+COMBINADO%0AETKFC06',
 'Alta produtividade em formato compacto para operações que buscam ampliar o cardápio com precisão.',
 'Formato', 'Compacto Profissional', 'Limpeza', 'Superfície em Inox',
 '["Controle preciso de temperatura e umidade","Excelente aproveitamento de espaço na linha quente"]',
 '{}', 2),

('prod-etkrv01', 'refrigerador-vertical-comercial-etkrv01', 'ETKRV01', 'Refrigerador Vertical Comercial ETKRV01', 'cat-refrigeracao', 1, 'Conservação',
 'https://placehold.co/600x500/F8F9FA/111827?text=REFRIGERADOR%0AETKRV01',
 'Conservação estável para ingredientes e insumos com acabamento em aço inoxidável e fechamento eficiente.',
 'Gabinete', 'Aço Inoxidável', 'Uso', 'Contínuo Comercial',
 '["Estabilidade térmica para preservação segura dos alimentos","Prateleiras ajustáveis e fácil higienização"]',
 '{}', 1),

('prod-etkcb02', 'balcao-refrigerado-de-apoio-etkcb02', 'ETKCB02', 'Balcão Refrigerado de Apoio ETKCB02', 'cat-refrigeracao', 1, 'Linha de Apoio',
 'https://placehold.co/600x500/F8F9FA/111827?text=BALCAO+REFRIGERADO%0AETKCB02',
 'Une superfície de apoio operacional à refrigeração próxima à estação de preparo.',
 'Função', 'Apoio + Refrigeração', 'Acabamento', 'Aço Inox',
 '["Otimiza o fluxo da cozinha reduzindo deslocamentos","Estrutura resistente para o dia a dia comercial"]',
 '{}', 2)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `parts` (`id`, `product_id`, `code`, `name`, `image_url`, `active`) VALUES
('part-1', 'prod-etkf21', 'PC-F21-01', 'Elemento Filtrante / Refil de Filtragem ETKF21', '', 1),
('part-2', 'prod-etkf21', 'PC-F21-02', 'Cesto em Aço Inox para Fritura ETKF21', '', 1),
('part-3', 'prod-etkf21', 'PC-F21-03', 'Placa de Comando / Painel Digital ETKF21', '', 1),
('part-4', 'prod-etkf21', 'PC-F21-04', 'Bomba / Conjunto de Filtragem Integrada ETKF21', '', 1),
('part-5', 'prod-etkg700', 'PC-G700-01', 'Filtro de Ar Removível do Condensador ETKG700', '', 1),
('part-6', 'prod-etkg700', 'PC-G700-02', 'Sensor / Termostato de Ciclo de Gelo ETKG700', '', 1),
('part-7', 'prod-etkl50', 'PC-L50-01', 'Braço de Pulverização 360° ETKL50', '', 1),
('part-8', 'prod-etkl50', 'PC-L50-02', 'Cesto de Lavagem Reforçado 50mm ETKL50', '', 1),
('part-9', 'prod-etkl60', 'PC-L60-01', 'Painel Touch LCD Impermeável ETKL60', '', 1),
('part-10', 'prod-etkfc10', 'PC-FC10-01', 'Gaxeta de Vedação da Porta ETKFC10', '', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `slides` (`id`, `position`, `active`, `title`, `subtitle`, `cta_label`, `link_url`, `desktop_image_url`, `mobile_image_url`) VALUES
('slide-1', 1, 1, 'Slide 1', '', '', '/produtos/fritadeira-aberta-etkf21', 'https://placehold.co/1600x470/111827/FFFFFF?text=ETK+EQUIPAMENTOS+%7C+SLIDE+01', 'https://placehold.co/800x900/111827/FFFFFF?text=ETK+SLIDE+01+MOBILE'),
('slide-2', 2, 1, 'Slide 2', '', '', '/produtos/fritadeira-aberta-etkf21', 'https://placehold.co/1600x470/E30613/FFFFFF?text=ETK+EQUIPAMENTOS+%7C+SLIDE+02', 'https://placehold.co/800x900/E30613/FFFFFF?text=ETK+SLIDE+02+MOBILE'),
('slide-3', 3, 1, 'Slide 3', '', '', '/categorias/maquinas-de-gelo', 'https://placehold.co/1600x470/1F2937/FFFFFF?text=ETK+EQUIPAMENTOS+%7C+SLIDE+03', 'https://placehold.co/800x900/1F2937/FFFFFF?text=ETK+SLIDE+03+MOBILE')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

INSERT INTO `clients` (`id`, `position`, `name`, `logo_url`, `active`) VALUES
('cli-1', 1, 'Cliente 1', 'https://placehold.co/220x80/FFFFFF/111827?text=CLIENTE+01+PNG', 1),
('cli-2', 2, 'Cliente 2', 'https://placehold.co/220x80/FFFFFF/E30613?text=CLIENTE+02+PNG', 1),
('cli-3', 3, 'Cliente 3', 'https://placehold.co/220x80/FFFFFF/111827?text=CLIENTE+03+PNG', 1),
('cli-4', 4, 'Cliente 4', 'https://placehold.co/220x80/FFFFFF/E30613?text=CLIENTE+04+PNG', 1),
('cli-5', 5, 'Cliente 5', 'https://placehold.co/220x80/FFFFFF/111827?text=CLIENTE+05+PNG', 1),
('cli-6', 6, 'Cliente 6', 'https://placehold.co/220x80/FFFFFF/E30613?text=CLIENTE+06+PNG', 1)
ON DUPLICATE KEY UPDATE `logo_url` = VALUES(`logo_url`);

INSERT INTO `trust_metrics` (`id`, `position`, `metric_value`, `metric_label`) VALUES
('m-1', 1, '+2.500', 'Equipamentos em operação (estimativa inicial)'),
('m-2', 2, '+450', 'Estabelecimentos atendidos (estimativa inicial)'),
('m-3', 3, 'Aço Inox', 'Construção focada em alta durabilidade'),
('m-4', 4, '100%', 'Atendimento consultivo e suporte dedicado')
ON DUPLICATE KEY UPDATE `metric_value` = VALUES(`metric_value`);

INSERT INTO `faqs` (`id`, `position`, `question`, `answer`, `active`) VALUES
('faq-1', 1, 'Como solicito o orçamento de um equipamento do catálogo?', 'Basta clicar em "Solicitar Orçamento no WhatsApp" no produto em destaque ou em "Ver mais" em qualquer equipamento do catálogo. Você será direcionado para o WhatsApp da ETK com o modelo e o código já identificados para atendimento direto com nossa equipe.', 1),
('faq-2', 2, 'O site realiza compras diretas no carrinho ou é um catálogo consultivo?', 'Este é um site catálogo consultivo da ETK Equipamentos. Como cada operação possui necessidades específicas de voltagem, capacidade, espaço e aplicação, o orçamento e o dimensionamento são feitos diretamente com nossos consultores pelo WhatsApp.', 1),
('faq-3', 3, 'Como funciona a solicitação de peças de reposição?', 'Acesse a seção "Peças" no menu superior, selecione primeiro o equipamento correspondente, depois escolha a peça desejada na lista vinculada, preencha seus dados de contato e envie a solicitação direto para o WhatsApp da ETK.', 1),
('faq-4', 4, 'Onde encontro o canal de Assistência Técnica da ETK?', 'Clique em "Assistência Técnica" no menu superior ou no rodapé para visualizar os canais de suporte técnico, orientações de manutenção preventiva e contato rápido com a equipe técnica.', 1),
('faq-5', 5, 'Os equipamentos são indicados para uso comercial contínuo?', 'Sim. A linha da ETK é voltada para operações profissionais como restaurantes, hamburguerias, bares, hotéis, padarias e cozinhas comerciais, priorizando materiais resistentes como o aço inoxidável e operação prática no dia a dia.', 1)
ON DUPLICATE KEY UPDATE `question` = VALUES(`question`);

INSERT INTO `site_settings` (`id`, `company_name`, `logo_url`, `tagline`, `whatsapp_number`, `whatsapp_display`, `phone_display`, `email`, `support_email`, `support_hours`, `region_text`, `instagram_url`, `featured_product_id`, `home_first_category_id`, `home_second_category_id`, `trust_title`, `trust_description`) VALUES
(1,
 'ETK Equipamentos',
 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEg_UN9zolTzhmfvnLqhCPDLwjq2fPHxAY-DvX4R3daWpegzrDXMMJu0nmZL4fLl_yk4sWajeW48GK0NzrOl3peiXIRIfyEHjGQ20rd3FKi2Ti6Qs_gcRYzYl2VJKCL0ve1rywRjtImljlC8cLKyCFrsBMzBq1qWdVA7NESD9iYtdwRF55M0yiA2NODFkVtn/s320/baixados%20(4).png',
 'Equipamentos profissionais para cozinhas, bares, hotéis e food service.',
 '5511999999999',
 '(11) 99999-9999',
 '(11) 4000-0000',
 'contato@etkequipamentos.com.br',
 'assistencia@etkequipamentos.com.br',
 'Segunda a Sexta, das 8h às 18h',
 'Atendimento consultivo e entregas em todo o Brasil',
 'https://www.instagram.com/etkequipamentos/',
 'prod-etkf21',
 'cat-fritadeiras',
 'cat-gelo',
 'Por que confiar na ETK',
 'A ETK Equipamentos desenvolve soluções robustas para cozinhas profissionais, bares, restaurantes e hotéis que buscam eficiência operacional, durabilidade em aço inoxidável e suporte próximo em cada etapa do negócio.'
)
ON DUPLICATE KEY UPDATE `company_name` = VALUES(`company_name`);
