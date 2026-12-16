<?php
declare(strict_types=1);

// Idiomas de la tienda: español (es, predeterminado) e inglés (en). El panel de administración siempre está en español.

function lang(): string
{
    static $lang = null;
    if ($lang !== null) { return $lang; }
    if (str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') || PHP_SAPI === 'cli') {
        return $lang = 'es';
    }
    $q = $_GET['lang'] ?? null;
    if ($q === 'es' || $q === 'en') {
        $lang = $q;
        if (!headers_sent()) {
            setcookie('shop_lang', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        }
        return $lang;
    }
    $c = $_COOKIE['shop_lang'] ?? '';
    if ($c === 'es' || $c === 'en') { return $lang = $c; }
    return $lang = (stripos((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 'en') === 0) ? 'en' : 'es';
}

/** Traduce una clave. Reemplaza {n}, {name}, etc. con $vars. */
function t(string $key, array $vars = []): string
{
    $row = I18N[$key] ?? null;
    $s = $row ? ($row[lang() === 'en' ? 1 : 0] ?? $row[0]) : $key;
    foreach ($vars as $k => $v) { $s = str_replace('{' . $k . '}', (string)$v, $s); }
    return $s;
}

/** Texto de un ajuste con versión en inglés opcional (p. ej. tagline / tagline_en). */
function setting_t(string $key): string
{
    $s = settings();
    if (lang() === 'en' && trim((string)($s[$key . '_en'] ?? '')) !== '') { return (string)$s[$key . '_en']; }
    return (string)($s[$key] ?? '');
}

/** Campo de producto en el idioma actual (name / name_en, description / description_en). */
function p_t(array $p, string $field): string
{
    if (lang() === 'en' && trim((string)($p[$field . '_en'] ?? '')) !== '') { return (string)$p[$field . '_en']; }
    return (string)($p[$field] ?? '');
}

/** Opciones (sabores) del producto en el idioma actual. Devuelve [valor_interno => etiqueta]. */
function p_options(array $p): array
{
    $es = product_options($p);
    $en = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)($p['options_en'] ?? '')) ?: []), 'strlen'));
    $out = [];
    foreach ($es as $i => $o) { $out[$o] = (lang() === 'en' && isset($en[$i])) ? $en[$i] : $o; }
    return $out;
}

function status_t(string $status): string
{
    return t('st_' . $status);
}

function lang_url(string $to): string
{
    $uri = strtok((string)($_SERVER['REQUEST_URI'] ?? '/'), '?') ?: '/';
    $params = $_GET;
    $params['lang'] = $to;
    return $uri . '?' . http_build_query($params);
}

const I18N = [
    // Navegación
    'nav_home' => ['Inicio', 'Home'],
    'nav_menu' => ['Menú', 'Menu'],
    'nav_how' => ['¿Cómo funciona?', 'How it works'],
    'nav_delivery' => ['Entregas', 'Delivery'],
    'nav_game' => ['Juego', 'Game'],
    'nav_account' => ['Mi cuenta', 'My account'],
    'nav_cart' => ['Pedido', 'Cart'],
    'login' => ['Iniciar sesión', 'Sign in'],
    'logout' => ['Cerrar sesión', 'Sign out'],
    'lang_switch' => ['English', 'Español'],
    'skip' => ['Saltar al menú', 'Skip to menu'],

    // Portada
    'meta_title' => ['Lógica Café · Café y cultura en Puebla | Pedidos en línea', 'Lógica Café · Coffee & culture in Puebla | Order online'],
    'meta_desc' => ['Lógica Café en Puebla: café de especialidad, desayunos todo el día, chilaquiles, chapatas, hamburguesas y postres. Pide en línea, paga seguro y recoge en la sucursal.', 'Lógica Café in Puebla: specialty coffee, all-day breakfast, chilaquiles, chapatas, burgers and desserts. Order online, pay securely and pick up at the café.'],
    'hero_1' => ['Pide en línea,', 'Order online,'],
    'hero_2' => ['recoge sin esperar.', 'skip the wait.'],
    'hero_lead' => ['Café de especialidad, desayunos todo el día, chapatas, hamburguesas y postres. Arma tu pedido, paga seguro y recógelo en Lógica Café a la hora que elijas.', 'Specialty coffee, all-day breakfast, chapatas, burgers and desserts. Build your order, pay securely and pick it up at Lógica Café at the time you choose.'],
    'see_menu' => ['Ver el menú', 'See the menu'],
    'badge_baked' => ['☕ Preparado al momento', '☕ Made to order'],
    'badge_secure' => ['🔒 Pago seguro', '🔒 Secure payment'],
    'badge_delivery' => ['📍 Recoge en la sucursal', '📍 Pick up at the café'],
    'promo_pill' => ['-{n}% comprando aquí', '-{n}% ordering here'],
    'promo_title' => ['{n}% de descuento en todo', '{n}% off everything'],
    'promo_text' => ['Todos los precios de nuestra tienda en línea tienen {n}% de descuento frente a las apps de entrega. ¡Pide directo y ahorra!', 'Every price in our online store is {n}% lower than on delivery apps. Order direct and save!'],
    'menu_kicker' => ['Nuestro menú', 'Our menu'],
    'menu_title' => ['Nuestra carta', 'Our menu'],
    'meta_keywords' => ['café Puebla, cafetería Puebla, Lógica Café, café de especialidad Puebla, desayunos Puebla, chilaquiles Puebla, chapatas, hamburguesas Puebla, postres Puebla, pedir café en línea', 'coffee Puebla, coffee shop Puebla, Lógica Café, specialty coffee Puebla, breakfast Puebla, chilaquiles Puebla, burgers Puebla, desserts Puebla, order coffee online'],
    'faq_kicker' => ['Dudas', 'FAQ'],
    'faq_title' => ['Preguntas frecuentes', 'Frequently asked questions'],
    'menu_sub' => ['Elige tus bebidas y platillos, escoge tu horario y recógelo calientito.', 'Pick your drinks and dishes, choose your time and pick it up hot.'],
    'menu_soon' => ['Pronto publicaremos nuestro menú.', 'Our menu is coming soon.'],
    'add' => ['Agregar', 'Add'],
    'sold_out' => ['Agotado', 'Sold out'],
    'flavors' => ['Sabores', 'Flavors'],
    'how_kicker' => ['Fácil y rápido', 'Quick and easy'],
    'step1_t' => ['Elige tu antojo', 'Pick your treat'],
    'step1_d' => ['Agrega bebidas y platillos al carrito y escoge tus opciones.', 'Add drinks and dishes to your cart and choose your options.'],
    'step2_t' => ['Elige la hora', 'Choose a time'],
    'step2_d' => ['Todo se prepara al momento: toma entre 25 y 30 minutos.', 'Everything is made to order: it takes 25 to 30 minutes.'],
    'step3_t' => ['Paga en línea', 'Pay online'],
    'step3_d' => ['Paga con CoDi desde la app de tu banco.', 'Pay with CoDi from your bank app.'],
    'step4_t' => ['Recoge tu pedido', 'Pick up your order'],
    'hours_title' => ['Horario de atención', 'Opening hours'],
    'closed' => ['Cerrado', 'Closed'],
    'from_to' => ['{a} a {b}', '{a} to {b}'],
    'where_title' => ['¿Dónde estamos?', 'Where are we?'],
    'questions' => ['Dudas o pedidos especiales:', 'Questions or special orders:'],
    'whatsapp_btn' => ['Escríbenos por WhatsApp', 'Message us on WhatsApp'],
    'maps_btn' => ['Ver en Google Maps', 'View on Google Maps'],
    'uber_title' => ['¿Lo quieres ya? También estamos en apps de entrega', 'Want it right now? We are also on delivery apps'],
    'uber_text' => ['Para antojos inmediatos pide por Uber Eats. Si puedes esperar a mañana, pide aquí y ahorra {n}%.', 'For instant cravings order on Uber Eats. If you can wait until tomorrow, order here and save {n}%.'],
    'uber_btn' => ['Pedir en Uber Eats', 'Order on Uber Eats'],
    'perks_kicker' => ['Beneficios', 'Perks'],
    'perks_title' => ['Clientes consentidos', 'Pampered customers'],
    'perk_card_t' => ['Tarjeta de cliente frecuente', 'Loyalty card'],
    'perk_card_d' => ['Cada {n} pedidos te regalamos una galleta estilo New York. Se suman solos al iniciar sesión.', 'Every {n} orders you get a free New York-style cookie. They add up automatically when you sign in.'],
    'perk_game_t' => ['Juega y gana', 'Play and win'],
    'perk_game_d' => ['Juega en nuestro minijuego: junta {n} puntos antes de cada compra y llévate una galletita de cortesía. ¡En cada pedido puedes ganar otra!', 'Play our mini game: collect {n} points before each order and get a free courtesy cookie. You can win one with every order!'],
    'perk_app_t' => ['Instala la app', 'Install the app'],
    'perk_app_d' => ['Agrega Lógica Café a tu pantalla de inicio y pide en segundos.', 'Add Lógica Café to your home screen and order in seconds.'],
    'play_btn' => ['Jugar ahora', 'Play now'],
    'my_card_btn' => ['Ver mi tarjeta', 'See my card'],
    'install_btn' => ['Instalar app', 'Install app'],
    'install_ios' => ['En iPhone: toca Compartir y luego “Agregar a inicio”.', 'On iPhone: tap Share, then “Add to Home Screen”.'],
    'install_done' => ['La app ya está instalada 🎉', 'The app is already installed 🎉'],
    'footer_made' => ['Hecho con ☕ en Puebla.', 'Made with ☕ in Puebla.'],
    'terms' => ['Términos y condiciones', 'Terms and conditions'],
    'privacy' => ['Aviso de privacidad', 'Privacy notice'],

    // Carrito y pago
    'cart_title' => ['Tu pedido', 'Your order'],
    'cart_empty' => ['Tu carrito está vacío.<br>¡Agrega algo rico!', 'Your cart is empty.<br>Add something tasty!'],
    'total' => ['Total', 'Total'],
    'you_save' => ['Ahorras {m} con el {n}% web', 'You save {m} with the {n}% web discount'],
    'delivery_h' => ['Recolección', 'Pickup'],
    'where_receive' => ['¿Dónde lo recoges?', 'Where do you pick it up?'],
    'other_point' => ['Otro punto cercano a CU', 'Another spot near CU'],
    'details_opt' => ['Detalles para encontrarte (opcional)', 'Details to find you (optional)'],
    'details_req' => ['¿En qué punto cercano? (obligatorio)', 'Which nearby spot? (required)'],
    'details_ph' => ['Ej. llevo sudadera roja', 'E.g. I’m wearing a red hoodie'],
    'details_ph_other' => ['Ej. Entrada de la Facultad de Ingeniería, CU', 'E.g. Engineering School entrance, CU'],
    'day' => ['Día', 'Day'],
    'time' => ['Hora', 'Time'],
    'your_data' => ['Tus datos', 'Your details'],
    'google_optional' => ['Opcional: llena tus datos, junta sellos y consulta tus pedidos.', 'Optional: autofill your details, collect stamps and see your orders.'],
    'name' => ['Nombre', 'Name'],
    'phone' => ['WhatsApp (opcional)', 'WhatsApp (optional)'],
    'email' => ['Correo (para tu comprobante)', 'Email (for your receipt)'],
    'notes' => ['Notas (opcional)', 'Notes (optional)'],
    'rewards_h' => ['Tus premios', 'Your rewards'],
    'use_free_cookie' => ['Usar mi galleta estilo New York GRATIS (cliente frecuente)', 'Use my FREE New York-style cookie (loyalty card)'],
    'use_mini' => ['Agregar mi galletita de cortesía GRATIS (premio del juego)', 'Add my FREE courtesy cookie (game prize)'],
    'free_flavor' => ['Relleno de tu galleta gratis', 'Filling of your free cookie'],
    'free_cookie_item' => ['Galleta estilo New York GRATIS · cliente frecuente', 'FREE New York-style cookie · loyalty card'],
    'mini_item' => ['Galletita de cortesía GRATIS · premio del juego', 'FREE courtesy cookie · game prize'],
    'pay_btn' => ['Pagar con CoDi', 'Pay with CoDi'],
    'pay_note' => ['Serás redirigido a pey para pagar con CoDi desde la app de tu banco. Tu pedido queda apartado cuando el pago se aprueba.', 'You will be redirected to pey to pay with CoDi from your bank app. Your order is reserved once the payment is approved.'],
    'accept_terms' => ['Al pagar aceptas los <a href="terminos.php" target="_blank">términos y condiciones</a>.', 'By paying you accept the <a href="terminos.php" target="_blank">terms and conditions</a>.'],
    'preparing' => ['Preparando tu pago…', 'Preparing your payment…'],
    'loading' => ['Cargando…', 'Loading…'],
    'added' => ['¡Agregado a tu pedido! ☕', 'Added to your order! ☕'],
    'add_to_cart' => ['Agregar al carrito', 'Add to cart'],
    'close' => ['Cerrar', 'Close'],
    'less' => ['Menos', 'Less'],
    'more' => ['Más', 'More'],
    'products_n' => ['{n} productos', '{n} items'],
    'product_1' => ['1 producto', '1 item'],
    'view_order' => ['Ver pedido →', 'View order →'],
    'hello' => ['¡Hola, {name}! ☕', 'Hi, {name}! ☕'],
    'err_empty' => ['Tu carrito está vacío.', 'Your cart is empty.'],
    'err_slot' => ['Elige el día y la hora de recolección.', 'Choose the pickup day and time.'],
    'err_slot_gone' => ['Ese horario ya no está disponible. Elige otro, por favor.', 'That time slot is no longer available. Please choose another one.'],
    'err_name' => ['Escribe tu nombre.', 'Enter your name.'],
    'err_phone' => ['Si escribes tu WhatsApp, deben ser 10 dígitos.', 'If you enter a WhatsApp number, it must be 10 digits.'],
    'err_email' => ['Escribe un correo válido.', 'Enter a valid email.'],
    'err_point' => ['Elige dónde quieres recoger tu pedido.', 'Choose where you want to pick up your order.'],
    'err_point_other' => ['Escribe en qué punto cercano quieres recibir tu pedido.', 'Tell us which nearby spot you want your order delivered to.'],
    'err_box' => ['Indica los sabores de “{name}”.', 'Tell us the flavors for “{name}”.'],
    'err_soldout' => ['“{name}” se agotó. Quítalo de tu carrito, por favor.', '“{name}” is sold out. Please remove it from your cart.'],
    'err_unavailable' => ['Uno de los productos ya no está disponible. Revisa tu carrito.', 'One of the products is no longer available. Please check your cart.'],
    'err_big' => ['Para pedidos tan grandes escríbenos directamente, por favor.', 'For orders this large please contact us directly.'],
    'err_save' => ['No se pudo guardar tu pedido. Inténtalo de nuevo.', 'We could not save your order. Please try again.'],
    'err_mp' => ['No se pudo iniciar el pago con CoDi. Inténtalo en unos minutos.', 'We could not start the CoDi payment. Please try again in a few minutes.'],
    'err_reward' => ['Ese premio ya no está disponible.', 'That reward is no longer available.'],
    'err_conn' => ['No pudimos cargar los horarios. Revisa tu conexión e inténtalo de nuevo.', 'We could not load the time slots. Check your connection and try again.'],
    'err_generic' => ['No se pudo crear tu pedido. Inténtalo de nuevo.', 'We could not create your order. Please try again.'],
    'no_slots' => ['No hay horarios disponibles en los próximos días.', 'There are no time slots available in the next few days.'],
    'closed_now' => ['Por el momento no estamos recibiendo pedidos en línea.', 'We are not taking online orders right now.'],
    'closed_day' => ['Hoy no recibimos pedidos en línea. ¡Vuelve mañana!', 'We are not taking online orders today. Come back tomorrow!'],
    'invalid' => ['Solicitud inválida.', 'Invalid request.'],

    // Cuenta
    'account_title' => ['Mi cuenta', 'My account'],
    'signin_prompt' => ['Entra con tu cuenta de Google para ver tu tarjeta de cliente frecuente, tus puntos y tus pedidos.', 'Sign in with your Google account to see your loyalty card, your points and your orders.'],
    'signin_note' => ['Usa el mismo correo con el que haces tus pedidos.', 'Use the same email you order with.'],
    'google_err' => ['No pudimos verificar tu cuenta de Google. Inténtalo de nuevo.', 'We could not verify your Google account. Please try again.'],
    'loyalty_title' => ['Tarjeta de cliente frecuente', 'Loyalty card'],
    'loyalty_desc' => ['Cada {n} pedidos pagados recibes una galleta estilo New York gratis.', 'Every {n} paid orders you get a free New York-style cookie.'],
    'loyalty_left' => ['Te faltan {n} pedidos para tu galleta gratis.', '{n} more orders until your free cookie.'],
    'loyalty_left_1' => ['¡Solo te falta 1 pedido para tu galleta gratis!', 'Just 1 more order until your free cookie!'],
    'loyalty_ready' => ['🎉 Tienes {n} galleta(s) gratis. Actívala al pagar tu próximo pedido.', '🎉 You have {n} free cookie(s). Use it at checkout on your next order.'],
    'points_title' => ['Puntos del juego', 'Game points'],
    'points_desc' => ['Junta {n} puntos y gana una galletita de cortesía en tu siguiente compra. Con cada compra el contador vuelve a cero para que ganes otra.', 'Collect {n} points to win a courtesy cookie on your next order. The counter resets with every order so you can win again.'],
    'points_progress' => ['{a} / {b} puntos', '{a} / {b} points'],
    'mini_ready' => ['🍪 ¡Ganaste tu galletita de cortesía! Se agrega gratis a tu próxima compra.', '🍪 You won your courtesy cookie! It is added free to your next order.'],
    'history_title' => ['Historial de pedidos', 'Order history'],
    'no_orders' => ['Aún no tienes pedidos.', 'You have no orders yet.'],
    'hist_pending' => ['Pendientes de pago', 'Awaiting payment'],
    'hist_pending_note' => ['Estos pedidos no están apartados hasta que se paguen. Puedes pagarlos o borrarlos.', 'These orders are not reserved until paid. You can pay or delete them.'],
    'hist_done' => ['Completados', 'Completed'],
    'st_completado' => ['Completado', 'Completed'],
    'st_pago_proceso' => ['Pago en proceso', 'Payment processing'],
    'pay_now_btn' => ['Pagar', 'Pay'],
    'delete_btn' => ['Borrar', 'Delete'],
    'delete_confirm' => ['¿Borrar? Toca otra vez', 'Delete? Tap again'],
    'delete_not_allowed' => ['Este pedido ya no se puede borrar.', 'This order can no longer be deleted.'],
    'delete_paid_found' => ['¡Este pedido ya está pagado! Actualizamos tu historial.', 'This order is already paid! We updated your history.'],
    'login_needed' => ['Inicia sesión para continuar.', 'Sign in to continue.'],
    'order_now' => ['Hacer un pedido', 'Place an order'],
    'orders_total' => ['{n} pedidos pagados', '{n} paid orders'],

    // Juego
    'game_title' => ['Atrapa las galletas', 'Catch the cookies'],
    'game_desc' => ['Mueve la taza para atrapar galletas y brownies. ¡Evita las cebollas! Tienes 3 vidas y 60 segundos.', 'Move the cup to catch cookies and brownies. Avoid the onions! You have 3 lives and 60 seconds.'],
    'game_controls' => ['Desliza el dedo, mueve el mouse o usa las flechas ← →.', 'Swipe, move your mouse or use the ← → arrow keys.'],
    'game_start' => ['¡Jugar!', 'Play!'],
    'game_again' => ['Jugar otra vez', 'Play again'],
    'game_over' => ['¡Fin del juego!', 'Game over!'],
    'score' => ['Puntos', 'Score'],
    'lives' => ['Vidas', 'Lives'],
    'game_saved' => ['+{n} puntos guardados en tu cuenta', '+{n} points saved to your account'],
    'game_login' => ['Inicia sesión para guardar tus puntos y ganar galletitas.', 'Sign in to save your points and win courtesy cookies.'],
    'rewards_progress' => ['🐾 Tarjeta: {s}/{e} sellos · 🎮 Juego: {p}/{g} puntos', '🐾 Card: {s}/{e} stamps · 🎮 Game: {p}/{g} points'],
    'rewards_cookie_ready' => ['¡Completaste tu tarjeta! Tienes una galleta estilo New York gratis.', 'You completed your card! You have a free New York-style cookie.'],
    'rewards_mini_ready' => ['¡Juntaste los puntos del juego! Tienes tu galletita de cortesía.', 'You collected the game points! You have your courtesy cookie.'],
    'promo_title' => ['{n}% de descuento en todo', '{n}% off everything'],
    'stamp_added' => ['🐾 ¡Sello agregado a tu tarjeta!', '🐾 Stamp added to your card!'],
    'stamp_count' => ['Llevas {s} de {e} sellos. Te faltan {l} para tu galleta estilo New York gratis.', 'You have {s} of {e} stamps. {l} more for your free New York-style cookie.'],
    'stamp_full' => ['🎉 ¡Completaste tu tarjeta! Tu próxima compra incluye una galleta estilo New York GRATIS.', '🎉 You completed your card! Your next order includes a FREE New York-style cookie.'],
    'order_has_cookie' => ['🎁 Esta compra incluye tu galleta estilo New York gratis de cliente frecuente.', '🎁 This order includes your free loyalty New York-style cookie.'],
    'order_has_mini' => ['🍪 Esta compra incluye tu galletita de cortesía del juego.', '🍪 This order includes your courtesy cookie from the game.'],
    'points_reset' => ['🎮 Tu contador del juego volvió a 0. ¡Junta {g} puntos otra vez y gana otra galletita en tu siguiente pedido!', '🎮 Your game counter is back to 0. Collect {g} points again to win another courtesy cookie on your next order!'],
    'promo_login' => ['Inicia sesión con Google (con este mismo correo) para ver tu tarjeta de sellos y jugar por tu galletita.', 'Sign in with Google (same email) to see your stamp card and play for your courtesy cookie.'],
    'promo_after_title' => ['Tus premios', 'Your rewards'],
    'game_login_pending' => ['Llevas {n} puntos sin guardar. Inicia sesión y se suman a tu cuenta automáticamente.', 'You have {n} unsaved points. Sign in and they will be added to your account automatically.'],
    'game_save_error' => ['No pudimos guardar tus puntos. Revisa tu conexión: lo intentaremos de nuevo.', 'We could not save your points. Check your connection: we will try again.'],
    'claimed_points' => ['🎉 Sumamos {n} puntos que ganaste antes de iniciar sesión.', '🎉 We added {n} points you won before signing in.'],
    'signed_as' => ['Jugando como {name} · tus puntos se guardan', 'Playing as {name} · your points are saved'],
    'not_signed' => ['No has iniciado sesión: tus puntos se guardarán cuando entres.', 'You are not signed in: your points will be saved when you sign in.'],
    'install_title' => ['Descarga la app de Lógica Café', 'Get the Lógica Café app'],
    'install_sub' => ['Pide en segundos desde tu pantalla de inicio. Gratis y sin ocupar espacio.', 'Order in seconds from your home screen. Free and takes no space.'],
    'install_how_t' => ['Cómo instalar la app', 'How to install the app'],
    'install_android' => ['Android (Chrome): toca el menú ⋮ y elige “Instalar app” o “Agregar a la pantalla principal”.', 'Android (Chrome): tap the ⋮ menu and choose “Install app” or “Add to Home screen”.'],
    'install_ios_full' => ['iPhone (Safari): toca el botón Compartir ⬆️ y luego “Agregar a inicio”.', 'iPhone (Safari): tap the Share button ⬆️, then “Add to Home Screen”.'],
    'install_desktop' => ['Computadora (Chrome o Edge): haz clic en el ícono de instalar ⊕ en la barra de direcciones.', 'Computer (Chrome or Edge): click the install icon ⊕ in the address bar.'],
    'install_inapp' => ['Si abriste la página desde Instagram, Facebook o WhatsApp, ábrela primero en Chrome o Safari.', 'If you opened this page from Instagram, Facebook or WhatsApp, open it in Chrome or Safari first.'],
    'got_it' => ['Entendido', 'Got it'],
    'not_now' => ['Ahora no', 'Not now'],
    'admin_panel' => ['Panel de administración', 'Admin panel'],
    'game_limit' => ['Llegaste al límite de partidas que suman puntos por hoy. ¡Vuelve mañana!', 'You reached today’s limit of scoring games. Come back tomorrow!'],
    'game_legend' => ['🍪 +10 · 🟫 +15 · ⭐ +50 · 🧅 −1 vida', '🍪 +10 · 🟫 +15 · ⭐ +50 · 🧅 −1 life'],
    // Otros juegos (todos suman a los mismos puntos)
    'games_pick' => ['Elige tu juego', 'Pick your game'],
    'games_sub' => ['Todos los juegos suman a tus puntos: junta {n} y gana una galletita gratis en tu pedido.', 'Every game adds to your points: collect {n} and win a free courtesy cookie with your order.'],
    'g_atrapa' => ['Atrapa galletas', 'Cookie Catch'],
    'g_saltarin' => ['Saltarín', 'Jumper'],
    'g_volador' => ['Volador', 'Flyer'],
    'g_rally' => ['Rally', 'Rally'],
    'saltarin_title' => ['Saltarín', 'Jumper'],
    'saltarin_desc' => ['Corre y salta por las plataformas. Junta galletas y brownies, pisa a las cebollas y llega a las banderitas. ¡No caigas a los huecos! 3 vidas y 90 segundos.', 'Run and jump across platforms. Grab cookies and brownies, stomp the onions and reach the flags. Don’t fall in the gaps! 3 lives and 90 seconds.'],
    'saltarin_legend' => ['🍪 +10 · 🟫 +15 · 🧅 pisada +20 · 🚩 +50', '🍪 +10 · 🟫 +15 · 🧅 stomp +20 · 🚩 +50'],
    'saltarin_controls' => ['Botones ◀ ▶ y ⤒ en pantalla, o flechas / A-D y espacio.', 'On-screen ◀ ▶ and ⤒ buttons, or arrows / A-D and space.'],
    'volador_title' => ['Volador', 'Flyer'],
    'volador_desc' => ['Toca la pantalla para que la taza aletee y pase entre las barras de chocolate. Si chocas, se acaba.', 'Tap to make the cup flap and fly between the chocolate bars. One hit and it’s over.'],
    'volador_legend' => ['🍫 cada barra +10 · 🍪 dorada +5', '🍫 each bar +10 · 🍪 golden +5'],
    'volador_controls' => ['Toca la pantalla, haz clic o usa espacio / ↑.', 'Tap the screen, click or press space / ↑.'],
    'rally_title' => ['Rally', 'Rally'],
    'rally_desc' => ['Maneja el carrito por colinas y montañas. Cada metro es 1 punto y la meta está a 1 km: ¡llega y ganas 1,000 puntos! Si el carro se voltea, pierdes.', 'Drive the cart over hills and mountains. Every meter is 1 point and the finish is 1 km away: make it and win 1,000 points! If the cart flips, you lose.'],
    'rally_legend' => ['📏 1 m = 1 punto · 🏁 1 km = 1,000 puntos', '📏 1 m = 1 point · 🏁 1 km = 1,000 points'],
    'rally_controls' => ['GAS y FRENO en pantalla, o flechas → ←. En el aire, el gas levanta el frente y el freno lo baja.', 'On-screen GAS and BRAKE, or → ← arrows. In the air, gas lifts the nose and brake lowers it.'],
    'tap_to_start' => ['Toca para volar', 'Tap to fly'],
    'bars_note' => ['🍫 Pasaste {n} barras', '🍫 You passed {n} bars'],
    'rally_crash' => ['¡Volcaste en el metro {m}!', 'You flipped at meter {m}!'],
    'rally_stuck' => ['Una montaña te detuvo en el metro {m}. Agarra vuelo antes de subir.', 'A mountain stopped you at meter {m}. Build up speed before climbing.'],
    'rally_time' => ['Se acabó el tiempo en el metro {m}.', 'Time ran out at meter {m}.'],
    'rally_goal' => ['🏁 ¡Llegaste a la meta de 1 km!', '🏁 You reached the 1 km finish!'],

    // Pedido
    'order_confirmed' => ['¡Pedido confirmado!', 'Order confirmed!'],
    'thanks_see' => ['Gracias, {name}. ¡Te esperamos en Lógica Café!', 'Thanks, {name}. See you at Lógica Café!'],
    'order_cancelled' => ['Pedido cancelado', 'Order cancelled'],
    'order_cancelled_d' => ['Este pedido fue cancelado. Si crees que es un error, escríbenos.', 'This order was cancelled. If you think this is a mistake, message us.'],
    'pay_processing' => ['Tu pago está en proceso', 'Your payment is processing'],
    'pay_processing_d' => ['En cuanto pey confirme tu pago CoDi, tu pedido quedará apartado. Si ya pagaste, actualiza esta página en unos segundos.', 'As soon as pey confirms your CoDi payment, your order will be reserved. If you already paid, refresh this page in a few seconds.'],
    'test_mode' => ['🧪 Modo de pruebas del hackatón: este pago CoDi se cobra solo por {a}.', '🧪 Hackathon test mode: this CoDi payment is charged only {a}.'],
    'qr_title' => ['Escanea el QR para pagar con CoDi', 'Scan the QR to pay with CoDi'],
    'qr_sub' => ['Total a pagar: {total}', 'Total to pay: {total}'],
    'qr_wait' => ['Esperando tu pago… esta pantalla se actualiza sola.', 'Waiting for your payment… this page updates by itself.'],
    'qr_expired' => ['El QR venció. Genera uno nuevo.', 'The QR expired. Generate a new one.'],
    'qr_paid' => ['¡Pago recibido!', 'Payment received!'],
    'qr_renew' => ['Generar nuevo QR', 'Generate a new QR'],
    'qr_step1' => ['Abre la app de tu banco y elige pagar con CoDi / escanear QR.', 'Open your bank app and choose CoDi / scan QR.'],
    'qr_step2' => ['Escanea este código y confirma el pago.', 'Scan this code and confirm the payment.'],
    'qr_step3' => ['Cuando el banco lo confirme, verás tu pedido pagado aquí.', 'When the bank confirms, your paid order will appear here.'],
    'not_paid' => ['Tu pedido aún no está pagado', 'Your order is not paid yet'],
    'not_paid_rejected' => ['El pago fue rechazado. Puedes intentarlo de nuevo con otro medio.', 'The payment was declined. You can try again with another method.'],
    'not_paid_d' => ['Completa el pago para apartar tu pedido.', 'Complete the payment to reserve your order.'],
    'order' => ['Pedido', 'Order'],
    'delivery' => ['Entrega', 'Delivery'],
    'status' => ['Estado', 'Status'],
    'where_deliver' => ['¿Dónde lo recoges?', 'Where do you pick it up?'],
    'keep_page' => ['Guarda esta página: es tu comprobante. Muestra tu número de pedido al recogerlo.', 'Keep this page: it is your receipt. Show your order number when you pick it up.'],
    'not_found' => ['No encontramos ese pedido', 'We could not find that order'],
    'back_menu' => ['Volver al menú', 'Back to the menu'],

    // Estados
    'st_pendiente_pago' => ['Pendiente de pago', 'Awaiting payment'],
    'st_pagado' => ['Pagado', 'Paid'],
    'st_preparando' => ['En preparación', 'Being prepared'],
    'st_listo' => ['Listo para recoger', 'Ready for pickup'],
    'st_entregado' => ['Entregado', 'Delivered'],
    'st_cancelado' => ['Cancelado', 'Cancelled'],

    'box_note' => ['Escribe los sabores que quieres en tu caja', 'Write the flavors you want in your box'],
    'my_card_btn' => ['Ver mi tarjeta', 'See my card'],
    'view_order' => ['Ver pedido →', 'View order →'],
    // Offline
    'offline_title' => ['Sin conexión', 'You are offline'],
];
