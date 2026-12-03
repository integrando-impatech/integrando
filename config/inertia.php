<?php

return [

    // Pages render in the browser. The server has no Node.js.
    'ssr' => ['enabled' => false],

    // The browser keeps the data of visited pages. After a logout, nobody can read it.
    'history' => ['encrypt' => true],

];
