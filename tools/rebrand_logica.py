"""Adapta la plantilla de repostería a Lógica Café (marca, colores, textos, menú, logos).
Se ejecutó una sola vez sobre la copia de la plantilla. Uso: python -X utf8 tools/rebrand_logica.py
"""
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PUB = ROOT / "public"


def rd(p):
    return p.read_text(encoding="utf-8")


def wr(p, s):
    p.write_text(s, encoding="utf-8", newline="\n")


# ---------------------------------------------------------------- i18n
I18N = {
    "meta_title": ["Lógica Café · Café y cultura en Puebla | Pedidos en línea", "Lógica Café · Coffee & culture in Puebla | Order online"],
    "meta_desc": ["Lógica Café en Puebla: café de especialidad, desayunos todo el día, chilaquiles, chapatas, hamburguesas y postres. Pide en línea, paga seguro y recoge en la sucursal.", "Lógica Café in Puebla: specialty coffee, all-day breakfast, chilaquiles, chapatas, burgers and desserts. Order online, pay securely and pick up at the café."],
    "hero_1": ["Pide en línea,", "Order online,"],
    "hero_2": ["recoge sin esperar.", "skip the wait."],
    "hero_lead": ["Café de especialidad, desayunos todo el día, chapatas, hamburguesas y postres. Arma tu pedido, paga seguro y recógelo en Lógica Café a la hora que elijas.", "Specialty coffee, all-day breakfast, chapatas, burgers and desserts. Build your order, pay securely and pick it up at Lógica Café at the time you choose."],
    "badge_baked": ["☕ Preparado al momento", "☕ Made to order"],
    "badge_delivery": ["📍 Recoge en la sucursal", "📍 Pick up at the café"],
    "menu_title": ["Nuestra carta", "Our menu"],
    "menu_sub": ["Elige tus bebidas y platillos, escoge tu horario y recógelo calientito.", "Pick your drinks and dishes, choose your time and pick it up hot."],
    "meta_keywords": ["café Puebla, cafetería Puebla, Lógica Café, café de especialidad Puebla, desayunos Puebla, chilaquiles Puebla, chapatas, hamburguesas Puebla, postres Puebla, pedir café en línea", "coffee Puebla, coffee shop Puebla, Lógica Café, specialty coffee Puebla, breakfast Puebla, chilaquiles Puebla, burgers Puebla, desserts Puebla, order coffee online"],
    "step1_t": ["Elige tu antojo", "Pick your treat"],
    "step1_d": ["Agrega bebidas y platillos al carrito y escoge tus opciones.", "Add drinks and dishes to your cart and choose your options."],
    "step2_t": ["Elige la hora", "Choose a time"],
    "step2_d": ["Todo se prepara al momento: toma entre 25 y 30 minutos.", "Everything is made to order: it takes 25 to 30 minutes."],
    "step3_d": ["Pago en línea seguro.", "Secure online payment."],
    "step4_t": ["Recoge tu pedido", "Pick up your order"],
    "hours_title": ["Horario de atención", "Opening hours"],
    "where_title": ["¿Dónde estamos?", "Where are we?"],
    "perk_card_d": ["Cada {n} pedidos te regalamos una galleta estilo New York. Se suman solos al iniciar sesión.", "Every {n} orders you get a free New York-style cookie. They add up automatically when you sign in."],
    "perk_game_d": ["Juega en nuestro minijuego: junta {n} puntos antes de cada compra y llévate una galletita de cortesía. ¡En cada pedido puedes ganar otra!", "Play our mini game: collect {n} points before each order and get a free courtesy cookie. You can win one with every order!"],
    "footer_made": ["Hecho con ☕ en Puebla.", "Made with ☕ in Puebla."],
    "delivery_h": ["Recolección", "Pickup"],
    "where_receive": ["¿Dónde lo recoges?", "Where do you pick it up?"],
    "err_slot": ["Elige el día y la hora de recolección.", "Choose the pickup day and time."],
    "err_point": ["Elige dónde quieres recoger tu pedido.", "Choose where you want to pick up your order."],
    "use_free_cookie": ["Usar mi galleta estilo New York GRATIS (cliente frecuente)", "Use my FREE New York-style cookie (loyalty card)"],
    "use_mini": ["Agregar mi galletita de cortesía GRATIS (premio del juego)", "Add my FREE courtesy cookie (game prize)"],
    "free_flavor": ["Relleno de tu galleta gratis", "Filling of your free cookie"],
    "free_cookie_item": ["Galleta estilo New York GRATIS · cliente frecuente", "FREE New York-style cookie · loyalty card"],
    "mini_item": ["Galletita de cortesía GRATIS · premio del juego", "FREE courtesy cookie · game prize"],
    "added": ["¡Agregado a tu pedido! ☕", "Added to your order! ☕"],
    "hello": ["¡Hola, {name}! ☕", "Hi, {name}! ☕"],
    "game_desc": ["Mueve la taza para atrapar galletas y brownies. ¡Evita las cebollas! Tienes 3 vidas y 60 segundos.", "Move the cup to catch cookies and brownies. Avoid the onions! You have 3 lives and 60 seconds."],
    "volador_desc": ["Toca la pantalla para que la taza aletee y pase entre las barras de chocolate. Si chocas, se acaba.", "Tap to make the cup flap and fly between the chocolate bars. One hit and it’s over."],
    "st_listo": ["Listo para recoger", "Ready for pickup"],
    "where_deliver": ["¿Dónde lo recoges?", "Where do you pick it up?"],
    "keep_page": ["Guarda esta página: es tu comprobante. Muestra tu número de pedido al recogerlo.", "Keep this page: it is your receipt. Show your order number when you pick it up."],
    "thanks_see": ["Gracias, {name}. ¡Te esperamos en Lógica Café!", "Thanks, {name}. See you at Lógica Café!"],
    "install_title": ["Descarga la app de Lógica Café", "Get the Lógica Café app"],
    "perk_app_d": ["Agrega Lógica Café a tu pantalla de inicio y pide en segundos.", "Add Lógica Café to your home screen and order in seconds."],
    "uber_title": ["¿Lo quieres ya? También estamos en apps de entrega", "Want it right now? We are also on delivery apps"],
}


def q(s):
    return "'" + s.replace("\\", "\\\\").replace("'", "\\'") + "'"


p = PUB / "app" / "i18n.php"
s = rd(p)
for k, (es, en) in I18N.items():
    s, n = re.subn(rf"^(\s*)'{k}' => \[.*\],\s*$", lambda m: f"{m.group(1)}'{k}' => [{q(es)}, {q(en)}],", s, flags=re.M)
    if n == 0:
        print("i18n: clave no encontrada", k)
for a, b in [("galleta clásica", "galleta estilo New York"), ("Galleta clásica", "Galleta estilo New York"), ("classic cookie", "New York-style cookie"),
             ("Classic cookie", "New York-style cookie"), ("galletita de 10 g", "galletita de cortesía"), ("10 g mini cookie", "courtesy cookie"),
             ("Galletita 10 g", "Galletita de cortesía"), ("mini cookies", "courtesy cookies"), ("mini cookie", "courtesy cookie"),
             ("la mascota", "la taza"), ("the mascot", "the cup")]:
    s = s.replace(a, b)
wr(p, s)

# ---------------------------------------------------------------- reemplazos globales (marca, ciudad, punto)
G = [("Tu Marca Repostería", "Lógica Café"), ("Tu Marca Bakery", "Lógica Café"), ("Menú Tu Marca", "Carta Lógica Café"),
     ("Tu Marca", "Lógica Café"), ("TUMARCA", "LOGICACAFE"), ("Tu Ciudad", "Puebla"),
     ("tu punto de entrega", "Lógica Café"), ("Tu punto de entrega", "Lógica Café"), ("your pickup point", "Lógica Café"),
     ("tudominio.com", "logicacafe.liminalcoded.com"), ("@tu_usuario", "@logicacafe")]
# colores y tipografía
C = [("#fbb85b", "#c9a961"), ("#ffe2b4", "#ecd9b0"), ("#fff1dc", "#f5e6d3"), ("#4a2c17", "#3a3028"), ("#7a4a26", "#4a3426"),
     ("#d9560b", "#8a5a2b"), ("#e2384d", "#8f3b2e"), ("#2e1c10", "#2a211b"), ("#fff8ef", "#faf6f0"), ("#f0dcc2", "#e6d7bd"),
     ("#8a6b55", "#7a6a5a"), ("#2e1a0c", "#1f1812"), ("#f5a63d", "#b8975a"), ("#fff4e2", "#f7ecd9"), ("#ffd9a0", "#e8d5a8"),
     ("rgba(74,44,23", "rgba(58,48,40"), ("rgba(251,184,91", "rgba(201,169,97"), ("rgba(255,248,239", "rgba(250,246,240"),
     ("Fredoka", "Playfair Display"), ("family=Playfair Display:", "family=Playfair+Display:")]
for f in PUB.rglob("*"):
    if not f.is_file() or f.suffix.lower() not in {".php", ".js", ".html", ".webmanifest", ".css", ".sql", ".txt"}:
        continue
    if f.name in {"menu_seed.php"}:
        continue
    t = rd(f)
    o = t
    for a, b in G + C:
        t = t.replace(a, b)
    t = t.replace("family=Playfair+Display:wght@400;500;600;700&family=Nunito", "family=Playfair+Display:wght@400;600;700&family=Nunito")
    if t != o:
        wr(f, t)

# ---------------------------------------------------------------- loyalty / checkout / admin
p = PUB / "app" / "loyalty.php"
s = rd(p).replace("name LIKE 'Galleta Cl%sica%'", "name LIKE 'Galleta Estilo New York%'").replace("(la galleta clásica)", "(la galleta estilo New York)")
wr(p, s)
p = PUB / "api" / "checkout.php"
s = rd(p).replace("Galletita 10 g · GRATIS", "Galletita de cortesía · GRATIS")
wr(p, s)
p = PUB / "admin" / "index.php"
s = rd(p)
for a, b in [("A hornear", "A preparar"), ("Resumen de producción (qué hornear)", "Resumen de producción (qué preparar)"),
             ("Galleta clásica <b>GRATIS</b>", "Galleta estilo New York <b>GRATIS</b>"), ("(tarjeta de 5 sellos)", "(tarjeta de cliente frecuente)"),
             ("galleta(s) clásica(s) gratis", "galleta(s) estilo New York gratis"), ("galletita(s) de 10 g", "galletita(s) de cortesía")]:
    s = s.replace(a, b)
wr(p, s)
p = PUB / "admin" / "tienda.php"
wr(p, rd(p).replace("galleta gratis cada N pedidos", "galleta estilo New York gratis cada N pedidos").replace('placeholder="Lógica Café"', 'placeholder="Lógica Café (recoger en sucursal)"'))
p = PUB / "admin" / "productos.php"
wr(p, rd(p).replace("Ej. Brownies triangulares", "Ej. Café caliente").replace("Pistache&#10;Rellena de Brownie", "Vainilla&#10;Avellana"))

# ---------------------------------------------------------------- layout: categorías en inglés
p = PUB / "app" / "layout.php"
s = rd(p)
s = re.sub(r"\$map = \[.*?\];", """$map = [
        'Extras de bebida' => 'Drink extras', 'Café caliente' => 'Hot coffee', 'Café frío' => 'Iced coffee',
        'Frappé-Lattes' => 'Frappé-Lattes', 'Cold Foams' => 'Cold foams', 'Sin café · Calientes' => 'Coffee-free · Hot',
        'Sin café · Frías' => 'Coffee-free · Iced', 'Frappés (sin café)' => 'Frappés (coffee-free)', 'Sodas y refrescos' => 'Sodas & soft drinks',
        'Malteadas' => 'Milkshakes', 'Para compartir' => 'To share', 'Desayunos' => 'Breakfast', 'Chilaquiles' => 'Chilaquiles',
        'Extras para tu platillo' => 'Dish extras', 'Sándwiches y toast' => 'Sandwiches & toast', 'Croissants' => 'Croissants',
        'Chapatas' => 'Chapatas', 'Hamburguesas' => 'Burgers', 'Postres' => 'Desserts', 'Panadería artesanal' => 'Artisan bakery',
    ];""", s, count=1, flags=re.S)
wr(p, s)

# ---------------------------------------------------------------- ajustes por defecto
p = PUB / "app" / "settings.php"
s = rd(p)
s = re.sub(r"'hours' => \[.*?\n        \],", """'hours' => [
            '0' => ['open' => true, 'start' => '09:00', 'end' => '21:00'],
            '1' => ['open' => true, 'start' => '08:00', 'end' => '21:00'],
            '2' => ['open' => true, 'start' => '08:00', 'end' => '21:00'],
            '3' => ['open' => true, 'start' => '08:00', 'end' => '21:00'],
            '4' => ['open' => true, 'start' => '08:00', 'end' => '21:00'],
            '5' => ['open' => true, 'start' => '08:00', 'end' => '21:00'],
            '6' => ['open' => true, 'start' => '09:00', 'end' => '21:00'],
        ],""", s, count=1, flags=re.S)
for a, b in [("'min_lead_days'      => 1,    // reservar de un día para otro", "'min_lead_days'      => 0,    // se puede pedir para hoy\n        'min_lead_minutes'   => 30,   // tiempo mínimo de preparación (25-30 min)"),
             ("'max_advance_days'   => 14,", "'max_advance_days'   => 7,"),
             ("'slot_minutes'       => 30,", "'slot_minutes'       => 15,"),
             ("'max_orders_per_slot'=> 0,", "'max_orders_per_slot'=> 6,"),
             ("'tagline'            => 'Postres artesanales · Horneados al momento',", "'tagline'            => 'Café y cultura · Preparado al momento',"),
             ("'store_name'         => 'Lógica Café Repostería',", "'store_name'         => 'Lógica Café',"),
             ("'address'            => 'Lógica Café, Puebla',", "'address'            => 'Lógica Café, Puebla, Pue.',"),
             ("'maps_url'           => '',", "'maps_url'           => 'https://maps.app.goo.gl/Useo7USm4teATePG9',"),
             ("'delivery_points'    => ['Lógica Café'],", "'delivery_points'    => ['Lógica Café (recoger en sucursal)'],"),
             ("'allow_custom_point' => true,", "'allow_custom_point' => false,"),
             ("'tagline_en'         => 'Handmade desserts · Freshly baked',", "'tagline_en'         => 'Coffee & culture · Made to order',"),
             ("'address_en'         => 'your pickup point, Puebla',", "'address_en'         => 'Lógica Café, Puebla, Mexico',"),
             ("'web_discount_pct'   => 15,", "'web_discount_pct'   => 0,"),
             ("'loyalty_every'      => 5,    // cada N pedidos pagados = 1 galleta clásica gratis", "'loyalty_every'      => 8,    // cada N pedidos pagados = 1 galleta estilo New York gratis")]:
    if a not in s:
        print("settings: no encontrado ->", a[:50])
    s = s.replace(a, b)
s = re.sub(r"'pickup_note'\s*=> '.*?',\n", "'pickup_note'        => 'Pide en línea y recoge en Lógica Café a la hora que elijas. Todo se prepara al momento (25-30 minutos).',\n", s, count=1)
s = re.sub(r"'pickup_note_en'\s*=> '.*?',\n", "'pickup_note_en'     => 'Order online and pick it up at Lógica Café at the time you choose. Everything is made to order (25-30 minutes).',\n", s, count=1)
wr(p, s)

# ---------------------------------------------------------------- horarios: tiempo mínimo de preparación
p = PUB / "app" / "schedule.php"
s = rd(p)
s = s.replace("$nowTs = time();", "$nowTs = time() + max(0, (int)($s['min_lead_minutes'] ?? 0)) * 60;", 1)
wr(p, s)

# ---------------------------------------------------------------- portada
p = PUB / "index.php"
s = rd(p)
s = s.replace('  <canvas id="hero3d" class="hero-canvas" aria-hidden="true"></canvas>\n', "")
s = s.replace("'@type' => 'Bakery'", "'@type' => 'CafeOrCoffeeShop'").replace("'Bakery' : 'Repostería'", "'Coffee shop' : 'Cafetería, desayunos, postres'")
s = s.replace("'addressRegion' => 'Puebla'", "'addressRegion' => 'Puebla'")
s = s.replace("assets/img/productos/brownie-turin.jpeg", "assets/img/logos/logo2.jpeg").replace("assets/img/productos/galleta-chispas.jpeg", "assets/img/logos/logo3.jpeg")
s = s.replace("🐾", "☕").replace("🍪", "🥐")
faq = """$faq = lang() === 'en' ? [
    ['Where are you and how do I get my order?', 'We are Lógica Café in Puebla. Order online, choose a pickup time and collect it at the café; show your order number.'],
    ['How long does it take?', 'Everything is made to order, so it takes between 25 and 30 minutes. Pick a time and we will have it ready.'],
    ['How can I pay?', 'Online and securely. Your order is confirmed once the payment is approved. Prices include 16% VAT.'],
    ['How does the loyalty card work?', "Sign in with Google and every {$every} paid orders you get a free New York-style cookie. You can also play our mini game: collect {$goalPts} points before each order to get a free courtesy cookie."],
    ['Do you have options without coffee?', 'Yes: matcha, chai, chocolate, taro, frappés, Italian sodas, milkshakes and more.'],
    ['Allergens', 'Our dishes may contain or contain traces of gluten, egg, milk, nuts, peanuts and soy. Tell us about any allergy in the order notes.'],
] : [
    ['¿Dónde están y cómo recibo mi pedido?', 'Estamos en Lógica Café, en Puebla. Pide en línea, elige una hora de recolección y pasa por tu pedido a la cafetería; muestra tu número de pedido.'],
    ['¿Cuánto tarda?', 'Todo se prepara al momento, por lo que toma entre 25 y 30 minutos. Elige tu hora y lo tendremos listo.'],
    ['¿Cómo puedo pagar?', 'En línea y de forma segura. Tu pedido queda confirmado cuando el pago se aprueba. Los precios ya incluyen el 16% de IVA.'],
    ['¿Cómo funciona la tarjeta de cliente frecuente?', "Inicia sesión con Google y cada {$every} pedidos pagados te regalamos una galleta estilo New York. Además, en nuestro minijuego junta {$goalPts} puntos antes de cada compra y llévate una galletita de cortesía."],
    ['¿Tienen bebidas sin café?', 'Sí: matcha, chai, chocolate, taro, frappés, sodas italianas, malteadas y más.'],
    ['Alérgenos', 'Nuestros platillos pueden contener o tener trazas de gluten, huevo, leche, nueces, cacahuate y soya. Avísanos de cualquier alergia en las notas del pedido.'],
];"""
s = re.sub(r"\$faq = lang\(\) === 'en' \? \[.*?\n\];", lambda m: faq, s, count=1, flags=re.S)
wr(p, s)

# ---------------------------------------------------------------- migrate: menú de Lógica Café
p = PUB / "app" / "migrate.php"
s = rd(p)
start = s.index("if ((int)q('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {")
end = s.index("if ((int)q('SELECT COUNT(*) FROM recipes')->fetchColumn() === 0) {")
seed = """if ((int)q('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {
    $products = require __DIR__ . '/menu_seed.php';
    $i = 0;
    foreach ($products as [$cat, $name, $desc, $price, $opts, $note, $img]) {
        $i += 10;
        q('INSERT INTO products (category, name, description, price, options, note_label, image, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$cat, $name, $desc, $price, $opts, $note, $img, $i, $now, $now]);
    }
    echo "Carta cargada (" . count($products) . " productos).\\n";
}

"""
s = s[:start] + seed + s[end:]
s = s.replace("'Receta de ejemplo (bórrala o edítala en el panel)', '12 piezas'", "'Receta de ejemplo (bórrala o edítala en el panel)', '1 porción'")
wr(p, s)
print("listo")
