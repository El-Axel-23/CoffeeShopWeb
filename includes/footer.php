<?php

$rutaBase = htmlspecialchars($base ?? '', ENT_QUOTES, 'UTF-8');

?>

    </main>

    <!-- Pie de página -->
    <footer class="w-full bg-crema text-moka">

        <div class="max-w-6xl mx-auto px-4 md:px-6 py-6 flex flex-col md:flex-row items-center justify-between gap-4 text-xs">

            <span class="text-center md:text-left">
                Coffee Shop · Un momento delicioso en cada sorbo
            </span>

            <div class="flex flex-wrap items-center justify-center gap-4">

                <a href="<?= $rutaBase ?>index.php#menu" class="hover:text-cafe hover:underline">
                    Menú
                </a>

                <span>·</span>

                <a href="<?= $rutaBase ?>quienes_somos.php" class="hover:text-cafe hover:underline">
                    Quiénes somos
                </a>

                <span>·</span>

                <a href="<?= $rutaBase ?>ubicacion.php" class="hover:text-cafe hover:underline">
                    Ubicación
                </a>

                <span>·</span>

                <a href="<?= $rutaBase ?>ayuda.php" class="hover:text-cafe hover:underline">
                    Ayuda
                </a>

            </div>

        </div>

    </footer>

</div>

</body>
</html>