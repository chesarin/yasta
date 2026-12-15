<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

lang();
$s = settings();
$wa = preg_replace('/\D/', '', (string)$s['whatsapp']);
$waTxt = $wa ? substr($wa, 0, 3) . ' ' . substr($wa, 3, 3) . ' ' . substr($wa, 6) : '';
$pct = rtrim(rtrim(number_format(web_discount_pct(), 1), '0'), '.');
$every = (int)$s['loyalty_every'];
$goal = number_format((int)$s['game_points_reward']);
$updated = '13/11/2026';
$en = lang() === 'en';

site_head(['title' => t('terms') . ' · Lógica Café', 'canonical' => 'terminos.php',
    'desc' => $en ? 'Terms and conditions and privacy notice of Lógica Café.' : 'Términos y condiciones y aviso de privacidad de Lógica Café.']);
site_header('');
?>
<!-- AVISO: texto de ejemplo. Revísalo con un profesional y adáptalo a tu negocio y país antes de publicar. -->
<main id="main" class="container narrow legal">
  <div class="order-card">
<?php if (!$en): ?>
    <h1>Términos y condiciones</h1>
    <p class="muted">Última actualización: <?= e($updated) ?></p>

    <h2>1. Quiénes somos</h2>
    <p><strong><?= e($s['store_name']) ?></strong> es un negocio casero de repostería en Puebla, México. No contamos con sucursal física: entregamos los pedidos en <?= e($s['address']) ?>. Contacto por WhatsApp: <?= e($waTxt) ?>.</p>

    <h2>2. Pedidos y reservaciones</h2>
    <ul>
      <li>Los pedidos en línea se reservan con al menos un día de anticipación y quedan confirmados únicamente cuando el pago CoDi (procesado por pey) se aprueba.</li>
      <li>Solo se pueden elegir los días y horarios de entrega que aparecen disponibles en la tienda. Los domingos no recibimos pedidos en línea.</li>
      <li>Los productos son artesanales: su forma, tamaño y decoración pueden variar ligeramente respecto a las fotografías.</li>
    </ul>

    <h2>3. Precios, promociones y pagos</h2>
    <ul>
      <li>Los precios están en pesos mexicanos (MXN) e incluyen impuestos.</li>
      <li>Todos los productos comprados en esta tienda en línea tienen <?= e($pct) ?>% de descuento sobre el precio de lista, el cual es el mismo que manejamos en otras plataformas. El descuento no aplica a pedidos hechos por otras plataformas.</li>
      <li>Los pagos se procesan con CoDi a través de pey. Lógica Café no almacena datos de tarjetas.</li>
      <li>Las promociones pueden cambiar o terminar en cualquier momento, sin afectar pedidos ya pagados.</li>
    </ul>

    <h2>4. Entregas</h2>
    <ul>
      <li>Entregamos en el punto y horario que elegiste (Lógica Café o un punto cercano que indiques). No hay entrega a domicilio fuera de la zona.</li>
      <li>Te esperamos hasta 15 minutos después de la hora elegida. Si no puedes llegar, avísanos por WhatsApp para reprogramar.</li>
      <li>Muestra tu número de pedido (por ejemplo, LC-0001) al recibirlo.</li>
    </ul>

    <h2>5. Cambios, cancelaciones y reembolsos</h2>
    <ul>
      <li>Puedes cancelar o cambiar tu pedido escribiéndonos por WhatsApp con al menos 24 horas de anticipación a la entrega; en ese caso te reembolsamos el total por el mismo medio.</li>
      <li>Con menos de 24 horas ya iniciamos la preparación, por lo que no hay reembolso, pero podemos reprogramar la entrega una vez.</li>
      <li>Si hay un problema con tu producto, escríbenos el mismo día con una foto y lo resolvemos.</li>
    </ul>

    <h2>6. Alérgenos</h2>
    <p>Nuestros productos contienen o pueden contener trigo (gluten), huevo, leche, cacao, cacahuate, avellana, pistache y otras nueces. Se elaboran en una cocina casera donde se manejan todos estos ingredientes.</p>

    <h2>7. Tarjeta de cliente frecuente</h2>
    <ul>
      <li>Por cada <?= e((string)$every) ?> pedidos pagados en esta tienda en línea, con tu cuenta de Google o con el mismo correo, recibes una galleta clásica gratis.</li>
      <li>El premio se activa al pagar tu siguiente pedido. No es canjeable por dinero ni transferible, y no aplica a pedidos cancelados o reembolsados.</li>
    </ul>

    <h2>8. Minijuego y puntos</h2>
    <ul>
      <li>Los puntos del juego se guardan solo con sesión iniciada. Si juntas <?= e($goal) ?> puntos antes de tu siguiente compra, recibes una galletita de 10 g de regalo en ese pedido.</li>
      <li>Con cada compra el contador de puntos vuelve a cero, así puedes ganar una galletita en cada pedido. Máximo una galletita por pedido.</li>
      <li>Hay un límite de partidas que suman puntos por día. Las partidas con puntajes imposibles o el uso de trampas anulan los puntos.</li>
      <li>Lógica Café puede modificar o terminar el juego y sus premios; una galletita ya ganada se respetará en tu siguiente compra dentro de 90 días.</li>
    </ul>

    <h2>9. App</h2>
    <p>Puedes instalar esta tienda como app en tu celular. Funciona igual que el sitio web y no requiere permisos especiales.</p>

    <h2 id="privacidad">Aviso de privacidad</h2>
    <p>De acuerdo con la Ley Federal de Protección de Datos Personales en Posesión de los Particulares, <?= e($s['store_name']) ?> es responsable del uso de tus datos.</p>
    <ul>
      <li><strong>Datos que recabamos:</strong> nombre, número de WhatsApp, correo electrónico, punto de entrega y, si inicias sesión con Google, tu nombre, correo y foto de perfil.</li>
      <li><strong>Para qué los usamos:</strong> preparar y entregar tus pedidos, contactarte sobre ellos, llevar tu tarjeta de cliente frecuente y tus puntos del juego.</li>
      <li><strong>Pagos:</strong> los datos de pago los recibe directamente tu banco y pey; nosotros no los vemos ni los guardamos.</li>
      <li><strong>No vendemos ni compartimos</strong> tus datos con terceros, salvo lo necesario para procesar el pago.</li>
      <li><strong>Tus derechos (ARCO):</strong> puedes pedir acceder, corregir, cancelar u oponerte al uso de tus datos escribiéndonos por WhatsApp al <?= e($waTxt) ?>.</li>
      <li><strong>Cookies:</strong> usamos solo las necesarias para tu carrito, idioma y sesión.</li>
    </ul>
<?php else: ?>
    <h1>Terms and conditions</h1>
    <p class="muted">Last updated: <?= e($updated) ?> · The Spanish version prevails in case of discrepancy.</p>

    <h2>1. Who we are</h2>
    <p><strong><?= e($s['store_name']) ?></strong> is a home bakery in Puebla, Mexico. We have no storefront: we deliver orders at <?= e(setting_t('address')) ?>. WhatsApp: <?= e($waTxt) ?>.</p>

    <h2>2. Orders</h2>
    <ul>
      <li>Online orders are reserved at least one day in advance and are confirmed only once the CoDi payment (processed by pey) is approved.</li>
      <li>Only the delivery days and times shown as available can be chosen. We do not take online orders on Sundays.</li>
      <li>Our products are handmade; shape, size and decoration may vary slightly from the photos.</li>
    </ul>

    <h2>3. Prices, promotions and payment</h2>
    <ul>
      <li>Prices are in Mexican pesos (MXN), taxes included.</li>
      <li>Every product bought in this online store has a <?= e($pct) ?>% discount off the list price, which is the same price we use on other platforms. The discount does not apply to orders placed through other platforms.</li>
      <li>Payments are processed with CoDi through pey. Lógica Café never stores card details.</li>
      <li>Promotions may change or end at any time without affecting paid orders.</li>
    </ul>

    <h2>4. Delivery</h2>
    <ul>
      <li>We deliver at the spot and time you chose (Lógica Café or a nearby spot you specify).</li>
      <li>We wait up to 15 minutes after the chosen time. If you cannot make it, message us on WhatsApp to reschedule.</li>
      <li>Show your order number (e.g. LC-0001) when you receive it.</li>
    </ul>

    <h2>5. Changes, cancellations and refunds</h2>
    <ul>
      <li>You can cancel or change your order by messaging us at least 24 hours before delivery; we will refund the full amount by the same means.</li>
      <li>With less than 24 hours’ notice we have already started baking, so there is no refund, but we can reschedule once.</li>
      <li>If there is a problem with your product, message us the same day with a photo and we will fix it.</li>
    </ul>

    <h2>6. Allergens</h2>
    <p>Our products contain or may contain wheat (gluten), egg, milk, cocoa, peanut, hazelnut, pistachio and other tree nuts, made in a home kitchen that handles all of these.</p>

    <h2>7. Loyalty card</h2>
    <ul>
      <li>For every <?= e((string)$every) ?> paid orders in this online store (with your Google account or the same email) you get a free classic cookie.</li>
      <li>The reward is applied at checkout on your next order. It has no cash value, is not transferable and does not count cancelled or refunded orders.</li>
    </ul>

    <h2>8. Mini game and points</h2>
    <ul>
      <li>Game points are saved only when you are signed in. If you collect <?= e($goal) ?> points before your next order, you get a free 10 g mini cookie with that order.</li>
      <li>The points counter resets with every order, so you can win a mini cookie on each order. Maximum one mini cookie per order.</li>
      <li>There is a daily limit of scoring games. Impossible scores or cheating void the points.</li>
      <li>Lógica Café may change or end the game and its prizes; prizes already earned will be honored for 90 days.</li>
    </ul>

    <h2>9. App</h2>
    <p>You can install this store as an app on your phone. It works like the website and needs no special permissions.</p>

    <h2 id="privacidad">Privacy notice</h2>
    <ul>
      <li><strong>Data we collect:</strong> name, WhatsApp number, email, delivery spot and, if you sign in with Google, your name, email and profile picture.</li>
      <li><strong>Why:</strong> to prepare and deliver your orders, contact you about them, and keep your loyalty card and game points.</li>
      <li><strong>Payments:</strong> payment details go directly to your bank and pey; we never see or store them.</li>
      <li><strong>We do not sell or share</strong> your data, except as needed to process payments.</li>
      <li><strong>Your rights:</strong> you can request access, correction, deletion or objection by messaging us on WhatsApp at <?= e($waTxt) ?>.</li>
      <li><strong>Cookies:</strong> we only use the cookies needed for your cart, language and session.</li>
    </ul>
<?php endif; ?>
  </div>
</main>
<?php site_footer(''); ?>
</body>
</html>
