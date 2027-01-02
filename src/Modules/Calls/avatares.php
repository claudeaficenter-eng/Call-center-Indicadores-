<?php
// Avatar de cada agente, por extensión de Issabel. Imágenes en public/assets/img/avatares/, recortadas de
// public/assets/img/Icons_svg/Faces.svg: hombre-1..4 (fila de arriba), mujer-1..4 (fila de abajo).
// La versión "-b" es la misma cara con un aro azul, para distinguir caras repetidas.
// También acepta otra imagen con su extensión, p. ej. 'hombre-5.png'.
// Si el agente no está en la lista sale la imagen genérica "persona".

const AVATARES = [
    '1139' => 'hombre-5.png', // Luis Adrián Rodríguez (recortado de public/assets/img/Icons_svg/Mascaracteres.jpeg)
    '1110' => 'hombre-2',   // Tomás Alegría
    '1106' => 'mujer-1',    // Viviana Camayo
    '1107' => 'mujer-2',    // Dayana Padilla
    '1109' => 'mujer-3',    // Luna Marcela Nery
    '1112' => 'mujer-4',    // Karen Ruano
    '1127' => 'mujer-1-b',  // Yorleny Papamija
    '1136' => 'mujer-2-b',  // Kelly Melissa Castro
    '1138' => 'mujer-3-b',  // Jessica Mendoza González
    '1126' => 'mujer-4-b',  // Anlly Vanessa Urrutia (ARL)
];

function avatar_url(?string $ext): string
{
    $img = AVATARES[(string)$ext] ?? 'persona';
    return 'assets/img/avatares/' . $img . (str_contains($img, '.') ? '' : '.svg');   // sin extensión = .svg
}

function avatar_img(?string $ext): string
{
    return '<img class="avatar" src="' . avatar_url($ext) . '" alt="" loading="lazy">';
}
