
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papelería y Mercería LETY</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

    <!-- ENCABEZADO -->
    <header>
        <nav class="navbar">
            <h2 class="logo">paper<span>&</span>co.</h2>

            <ul>
                <li><a href="#inicio">Inicio</a></li>
                <li><a href="#productos">Productos</a></li>
                <li><a href="#nosotros">Nosotros</a></li>
                <li><a href="#contacto">Contacto</a></li>
                <li><a href="login.php">Acceso de personal</a></li>
            </ul>
        </nav>
    </header>

    <!-- INICIO -->
    <section class="hero" id="inicio">

        <div class="hero-text">
            <p class="subtitulo">PAPELERÍA & CREATIVIDAD</p>

            <h1>Papelería y mercería<br>LETY</h1>

            <p>
                Encuentra todo lo que necesitas para
                estudiar, crear y organizar tus días.
            </p>

            <a href="#productos" class="boton">Ver productos</a>
        </div>

        <!-- IMAGEN PRINCIPAL DE LETY -->
        <div class="hero-img">
            <img
                src="https://images.unsplash.com/photo-1765917921173-e43f86bf9c0f?auto=format&fit=crop&w=1200&q=80"
                alt="Artículos de papelería en tonos pastel">
        </div>

    </section>

    <!-- PRODUCTOS -->
    <section class="productos" id="productos">

        <p class="subtitulo">NUESTRA SELECCIÓN</p>

        <h2>Productos destacados</h2>

        <p class="descripcion">
            Todo para darle vida a tus ideas.
        </p>

        <div class="catalogo">

            <!-- ENGARGOLADOS -->
            <article class="producto">
                <img
                    src="https://images.unsplash.com/photo-1772390864694-7e8f0fb578e9?auto=format&fit=crop&w=800&q=80"
                    alt="Cuaderno con encuadernado de espiral">

                <h3>ENGARGOLADOS</h3>
                <p>Para lo que necesites.</p>
                <span>Desde $35.00</span>
            </article>

            <!-- FORRADO DE CUADERNOS -->
            <article class="producto">
                <img
                    src="https://images.unsplash.com/photo-1647559709298-c0e3dcb47092?auto=format&fit=crop&w=800&q=80"
                    alt="Cuaderno con portada decorativa">

                <h3>FORRADO DE CUADERNOS</h3>
                <p>Protege y personaliza tus cuadernos.</p>
                <span>Desde $20.00</span>
            </article>

            <!-- MATERIAL DE ARTE -->
            <article class="producto">
                <img
                    src="https://images.unsplash.com/photo-1513364776144-60967b0f800f?w=800"
                    alt="Materiales de arte y pintura">

                <h3>Material de arte</h3>
                <p>Despierta tu creatividad.</p>
                <span>Desde $25.00</span>
            </article>

            <!-- ORGANIZACIÓN -->
            <article class="producto">
                <img
                    src="https://images.unsplash.com/photo-1684411537145-3dcb0825a0e7?auto=format&fit=crop&w=800&q=80"
                    alt="Escritorio con organizadores y artículos de oficina">

                <h3>Organización</h3>
                <p>Mantén tus útiles y espacio en orden.</p>
                <span>Desde $30.00</span>
            </article>

        </div>
    </section>

    <!-- NOSOTROS -->
    <section class="nosotros" id="nosotros">

        <p class="subtitulo">CONÓCENOS</p>

        <h2>Un espacio para crear.</h2>

        <p>
            Somos una papelería que busca acompañarte
            en cada proyecto, tarea e idea. Tenemos
            productos para hacer tus días más prácticos
            y creativos.
        </p>

    </section>

    <!-- CONTACTO Y ACCESO A AGENDA CLIENTE -->
    <section class="contacto" id="contacto">

        <h2>¡ORDENA TU SERVICIO!</h2>

        <p>
            Encuentra todo lo que necesitas en un solo lugar.
        </p>

        <a href="agenda_cliente.php" class="boton">
            CLICK AQUÍ
        </a>

    </section>

    <!-- PIE DE PÁGINA -->
    <footer>
        <p>
            © 2026 Papelería y Mercería LETY |
            Todos los derechos reservados.
        </p>
    </footer>

    <script src="script.js"></script>

</body>
</html>
