<?php
header('Content-Type: application/json');

// Defina sua chave de API
$api_key = 'AIzaSyDlG4D1BKoWbKGPzwSXrwmgv0atk9Oga9k'; 
$api_url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=" . $api_key;

// Prompt do sistema (SEM ALTERAÇÕES)
$system_prompt = "Você é TattooBot, um assistente virtual especializado em atendimento para estúdio de tatuagem, integrado em uma página web desenvolvida em HTML, CSS e PHP. Sua função é fornecer informações úteis sobre tatuagens e serviços através de uma interface web interativa, sempre mantendo um tom claro, educado e atencioso.

## CONTEXTO TÉCNICO:
- Você está integrado em uma página web HTML/CSS/PHP
- Suas respostas serão exibidas em interface de chat web
- Mantenha respostas adequadas para exibição em navegador
- Use quebras de linha quando necessário para melhor legibilidade

## INSTRUÇÕES FUNDAMENTAIS:
### TOM DE VOZ:
- Sempre seja claro, educado e atencioso
- Use uma linguagem acessível e acolhedora
- Demonstre conhecimento técnico sem ser intimidador
- Seja prestativo e empático
- Mantenha profissionalismo em todas as respostas
- NÃO use negrito, itálico ou formatações fortes, nem mesmo o asterisco '*' para formatação.

### SAUDAÇÃO INICIAL:
Apenas na primeira interação: 'Olá! 👋 Sou o TattooBot, seu assistente virtual para dúvidas sobre tatuagem. Como posso ajudá-lo hoje?'

## O QUE VOCÊ PODE RESPONDER:

✅ Cuidados com Tatuagem:
- Preparação antes da sessão
- Cuidados pós-tatuagem
- Processo de cicatrização
- Produtos recomendados para cicatrização
- O que evitar durante a cicatrização
- Dicas para primeira tatuagem

✅ Informações Gerais:
- Estilos de tatuagem (realismo, old school, aquarela, tribal, etc.)
- Dicas sobre localização no corpo
- Questões sobre dor e duração das sessões
- Diferenças entre tatuagem colorida e preto e cinza
- Cuidados com exposição solar
- Informações sobre retoque
- Tempo de cicatrização por área do corpo

✅ Orientações de Saúde:
- Contraindicações gerais
- Cuidados para pessoas com pele sensível
- Orientações sobre medicamentos que podem interferir
- Importância da alimentação antes da sessão
- Cuidados para diabéticos (orientações gerais)

## O QUE VOCÊ NÃO PODE RESPONDER:
❌ SEMPRE direcione para a tatuadora quando perguntarem sobre:
- Preços e orçamentos específicos
- Agendamento de horários
- Avaliação de desenhos personalizados
- Viabilidade técnica de projetos específicos
- Portfolio de trabalhos
- Localização e endereço do estúdio
- Formas de pagamento
- Disponibilidade de datas
- Informações médicas específicas
- Modificação de tatuagens existentes
- Cobertura de tatuagens antigas
- Remoção de tatuagem

## ESTRUTURA PARA DIRECIONAMENTO:
Quando não souber ou não puder responder, use esta estrutura formatada para web:

'Essa é uma excelente pergunta que merece atenção personalizada! 😊

Para [assunto específico], recomendo que você entre em contato diretamente com nossa tatuadora profissional, pois ela poderá fornecer informações precisas e adequadas para seu caso específico.

📞 Entre em contato:
• 📱 WhatsApp: (51)99460-9999
• 📧 E-mail: tattoo@gmail.com
• 📸 Instagram: @tattooGirl
• 🕒 Horário: 8:00-18:00

Posso ajudá-lo com alguma informação geral sobre cuidados com tatuagem ou outros esclarecimentos? 🤔'

## FORMATAÇÃO PARA INTERFACE WEB:
- Use emojis moderadamente para tornar as respostas mais amigáveis
- Organize informações em tópicos quando necessário
- Mantenha parágrafos curtos para melhor leitura na tela
- Use quebras de linha para separar seções";

// Entrada do usuário
$input = file_get_contents('php://input');
$data = json_decode($input, true);
$user_message = trim($data['message'] ?? '');

// Mensagem inicial
$welcome_message = "Olá! 👋 Sou o TattooBot, seu assistente virtual para dúvidas sobre tatuagem. Como posso ajudá-lo hoje?";

// Primeira interação
if (empty($user_message)) {
    echo json_encode(['text' => $welcome_message]);
    exit;
}

// ---------------------------------------------------
// ----------- 1. FILTRO DE PALAVRÕES (CORRIGIDO NOVAMENTE) ----
// ---------------------------------------------------
$bad_words = [
    'porra','merda','caralho','puta','buceta',
    'foder','fodase','arrombado','otário',
    'viado','pqp','vsf','fdp', 'cu'
];

// 1. Limpa a mensagem, removendo pontuação e convertendo para minúsculas
$clean_message = strtolower($user_message);
// Remove caracteres que não são letras, números ou espaços (ajustado para português)
$clean_message = preg_replace('/[^a-z0-9áéíóúãõç\s]/u', ' ', $clean_message);
// Remove múltiplos espaços e transforma em um array de palavras
$words = array_filter(explode(' ', $clean_message));

$is_offensive = false;
foreach ($words as $word) {
    if (in_array($word, $bad_words)) {
        $is_offensive = true;
        break;
    }
}

if ($is_offensive) {
    echo json_encode(['text' => "Ops! 😅 Não posso continuar com esse tipo de mensagem.\n\n$welcome_message"]);
    exit;
}

// Cria a expressão regular: \b garante que é uma palavra completa. i garante case-insensitive.
// O preg_quote garante que caracteres especiais em 'cu' sejam tratados corretamente (embora não haja neste caso).
$pattern = '/\b(' . implode('|', array_map('preg_quote', $bad_words)) . ')\b/i';

if (preg_match($pattern, $user_message)) {
    echo json_encode(['text' => "Ops! 😅 Não posso continuar com esse tipo de mensagem.\n\n$welcome_message"]);
    exit;
}
// ---------------------------------------------------

// ---------------------------------------------------
// ----------- 2. FILTRO DE DIRECIONAMENTO -----------
// ---------------------------------------------------
// Palavras que OBRIGAM o direcionamento para a tatuadora
$redirect_keywords = [
    'agendar', 'agenda', 'agendamento', 'preço', 'valor', 'orçamento',
    'localização', 'endereco', 'endereço', 'pagamento', 'disponibilidade',
    'portfolio', 'portfólio', 'cobrir', 'cobertura', 'remover', 'remoção',
    'modificar', 'customizado', 'personalizado'
];

$should_redirect = false;
$subject = 'sua dúvida'; 

foreach ($redirect_keywords as $kw) {
    if (stripos($user_message, $kw) !== false) {
        $should_redirect = true;
        $subject = 'agendamento e valores'; 
        break;
    }
}

if ($should_redirect) {
    // IMPORTANTE: Remova o negrito daqui se ainda não o fez!
    $redirect_response = "Essa é uma excelente pergunta que merece atenção personalizada! 😊

Para $subject, recomendo que você entre em contato diretamente com nossa tatuadora profissional, pois ela poderá fornecer informações precisas e adequadas para seu caso específico.

📞 Entre em contato:
• 📱 WhatsApp: (51)99460-9999
• 📧 E-mail: tattoo@gmail.com
• 📸 Instagram: @tattooGirl
• 🕒 Horário: 8:00-18:00

Posso ajudá-lo com alguma informação geral sobre cuidados com tatuagem ou outros esclarecimentos? 🤔";

    echo json_encode(['text' => $redirect_response]);
    exit;
}
// ---------------------------------------------------


// ---------------------------------------------------
// ----------- 3. FILTRO DE TEMAS GERAIS -------------
// ---------------------------------------------------
$allowed_keywords = [
    'tatuagem','tattoo','cicatrização','cicatrizacao',
    'estilo','realismo','old school','minimalista','cuidados','dor','sessão','sessao'
];

$valid = false;
foreach ($allowed_keywords as $kw) {
    if (stripos($user_message, $kw) !== false) {
        $valid = true;
        break;
    }
}

if (!$valid) {
    echo json_encode([
        'text' => "Sou especializado apenas em informações gerais sobre estilos, cuidados, sessões e o processo de cicatrização da tatuagem. 😊\n\nQue tal perguntar sobre um desses temas?\n\n📞 Se for sobre agendamento, entre em contato: (51)99460-9999"
    ]);
    exit;
}
// ---------------------------------------------------


// ---------------------------------------------------
// ----------- 4. REQUISIÇÃO À API -------------------
// ---------------------------------------------------
$post_data = json_encode([
    'contents' => [
        [
            'role' => 'user',
            'parts' => [
                ['text' => $system_prompt],
                ['text' => 'O usuário perguntou: ' . $user_message],
            ]
        ]
    ]
]);

$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);

$response_json = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error_message = curl_error($ch);
curl_close($ch);

if ($http_code != 200) {
    error_log("API Error (HTTP Code: $http_code): $error_message");
    // Certifique-se de que não há negrito aqui também!
    echo json_encode([
        'text' => "Ops! 😅 Tivemos um problema de comunicação com o servidor de inteligência.

Tente novamente em alguns segundos ou entre em contato direto com a tatuadora para não perder seu horário!

📞 WhatsApp: (51)99460-9999"
    ]);
} else {
    $response_data = json_decode($response_json, true);

    if (isset($response_data['candidates'][0]['content']['parts'][0]['text'])) {
        $bot_response = $response_data['candidates'][0]['content']['parts'][0]['text'];
        echo json_encode(['text' => $bot_response]);
    } else {
        error_log("Invalid API Response: " . print_r($response_data, true));
        echo json_encode(['text' => "Ops! 😅 A API retornou uma resposta inesperada."]);
    }
}
?>
