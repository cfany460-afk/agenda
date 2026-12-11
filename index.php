
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papelería y Mercería LETY</title>
    <link rel="stylesheet" href="estilos.css">

    <!-- ESTILOS DE LA VENTANA DE CRÉDITOS -->
    <style>
        /* ENCABEZADO FIJO */
        body > header {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            z-index: 99999 !important;
            background: #fff !important;
        }

        body {
            padding-top: 75px;
        }

        .creditos-btn {
            background: #b58b70;
            color: white;
            border: none;
            padding: 9px 18px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            margin-top: 12px;
        }

        .creditos-btn:hover {
            background: #967057;
        }

        .creditos-modal {
            display: none;
            position: fixed;
            z-index: 100000;
            inset: 0;
            background: rgba(0, 0, 0, 0.55);
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .creditos-contenido {
            background: #fffaf7;
            width: 100%;
            max-width: 430px;
            padding: 35px 30px;
            border-radius: 12px;
            text-align: center;
            position: relative;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.2);
            animation: aparecerCreditos 0.25s ease;
        }

        .creditos-contenido h2 {
            color: #b58b70;
            font-size: 28px;
            margin-bottom: 22px;
        }

        .creditos-contenido p {
            color: #777;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 5px;
        }

        .creditos-contenido .creditos-titulo {
            color: #39332f;
            font-weight: bold;
            margin-top: 15px;
        }

        .cerrar-creditos {
            position: absolute;
            top: 10px;
            right: 15px;
            border: none;
            background: none;
            font-size: 28px;
            color: #967057;
            cursor: pointer;
        }

        @keyframes aparecerCreditos {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 120px;
            }
        }

        @media (max-width: 450px) {
            body {
                padding-top: 135px;
            }
        }
    </style>
</head>
<body>

    <!-- ENCABEZADO -->
    <header>
        <nav class="navbar">
            <!-- <h2 class="logo">paper<span>&</span>co.</h2>-->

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
            </article>

            <!-- FORRADO DE CUADERNOS -->
            <article class="producto">
                <img
                    src="https://images.unsplash.com/photo-1647559709298-c0e3dcb47092?auto=format&fit=crop&w=800&q=80"
                    alt="Cuaderno con portada decorativa">

                <h3>FORRADO DE CUADERNOS</h3>
                <p>Protege y personaliza tus cuadernos.</p>
            </article>

            <!-- MATERIAL DE ARTE -->
            <article class="producto">
                <img
                    src="https://images.unsplash.com/photo-1513364776144-60967b0f800f?w=800"
                    alt="Materiales de arte y pintura">

                <h3>Material de arte</h3>
                <p>Despierta tu creatividad.</p>
            </article>

            <!-- ORGANIZACIÓN -->
            <article class="producto">
                <img
                    src="https://images.unsplash.com/photo-1684411537145-3dcb0825a0e7?auto=format&fit=crop&w=800&q=80"
                    alt="Escritorio con organizadores y artículos de oficina">

                <h3>Organización</h3>
                <p>Mantén tus útiles y espacio en orden.</p>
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
            <br><br>
            <strong>📞 Contáctanos:</strong>
            <br>
            833 322 7774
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

        <button class="creditos-btn" onclick="abrirCreditos()">
            Créditos
        </button>
    </footer>

    <!-- VENTANA DE CRÉDITOS -->
    <div class="creditos-modal" id="ventanaCreditos"
         onclick="cerrarSiFondo(event)">

        <div class="creditos-contenido">

            <button class="cerrar-creditos"
                    onclick="cerrarCreditos()"
                    aria-label="Cerrar">
                &times;
            </button>

            <h2>Créditos</h2>

            <p class="creditos-titulo">Sistema web</p>
            <p>Papelería y Mercería LETY</p>

            <p class="creditos-titulo">Desarrollado por</p>
            <p>Stefany Cervantes Maya</p>
            <p>Cielo Deixire Hernanndes Mendez</p>
            <p>Lorena Reinaga Camacho</p>
            <p>Mia Celeste Garrido Hernandez</p>

            <p class="creditos-titulo">Institución</p>
            <p>Instituto Tecnológico de Altamira</p>

            <p class="creditos-titulo">Año</p>
            <p>2026</p>

        </div>
    </div>

    <!-- FUNCIONES DE CRÉDITOS -->
    <script>
        function abrirCreditos() {
            document.getElementById("ventanaCreditos").style.display = "flex";
        }

        function cerrarCreditos() {
            document.getElementById("ventanaCreditos").style.display = "none";
        }

        function cerrarSiFondo(event) {
            if (event.target.id === "ventanaCreditos") {
                cerrarCreditos();
            }
        }

        document.addEventListener("keydown", function(event) {
            if (event.key === "Escape") {
                cerrarCreditos();
            }
        });
    </script>

    <script src="script.js"></script>

</body>
</html>
