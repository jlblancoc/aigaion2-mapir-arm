# Aigaion 3
Publication lists for research groups (PHP/MySQL): the fork of [Aigaion 2](http://www.aigaion.de/) of the MAPIR and ARM groups, with research groups and projects, lists and summary cards to embed in other web pages, and import from DOI, arXiv, BibTeX and OpenAlex.

## Requirements

PHP 8.4 or later with the `mysqli` extension (`gd`, `mbstring` and `xml` are recommended) and MySQL 5.7 or later (tested with MySQL 8.0 and 8.4, and PHP 8.4 and 8.5).

## Partes importantes

Exportadores:
* [mapir_formatted_list](https://github.com/jlblancoc/aigaion3/blob/master/aigaionengine/views/export/mapir_formatted_list.php)
* [mapir_formatted_image_list](https://github.com/jlblancoc/aigaion3/blob/master/aigaionengine/views/export/mapir_formatted_image_list.php)

Generadores de listados:
* [byauthor](https://github.com/jlblancoc/aigaion3/blob/f5bddb5b252b9c7f9f8d3a61b9b54049d800f291/aigaionengine/controllers/export.php#L234)
* [bytopic](https://github.com/jlblancoc/aigaion3/blob/f5bddb5b252b9c7f9f8d3a61b9b54049d800f291/aigaionengine/controllers/export.php#L161)

Userfields:
* En [este fichero](https://github.com/jlblancoc/aigaion3/blob/master/aigaionengine/helpers/my_userfields.php) se pueden editar la lista de userfields que aparecen al editar una publicación.

URL call: 
* [formato de la URL](https://github.com/jlblancoc/aigaion3/blob/master/mapir_pub_export.php#L87)
* [How to call it](https://github.com/jlblancoc/aigaion3/blob/master/HowTo_Use_It.md)

## Videotutoriales

* Parte 1: Introducción y uso básico

[![Aigaion2 videotutorial](http://img.youtube.com/vi/fh6b9UBsrI8/0.jpg)](http://www.youtube.com/watch?v=fh6b9UBsrI8 "Tutorial: Aigaion II (gestor listados de publicaciones online) - (Parte 1) ")

* Parte 2: Uso de topics para agrupar publicaciones

[![Aigaion2 videotutorial](http://img.youtube.com/vi/vblxmbGiP4A/0.jpg)](http://www.youtube.com/watch?v=vblxmbGiP4A "Tutorial: Aigaion II (gestor listados de publicaciones online) - (Parte 2) ")

* Parte 3: Estadísticas sobre cuartiles y terciles

[![Aigaion2 videotutorial](http://img.youtube.com/vi/-SWc0dF6_is/0.jpg)](http://www.youtube.com/watch?v=-SWc0dF6_is "Tutorial: Aigaion II (gestor listados de publicaciones online) - (Parte 3) ")

## Importar listado desde Python

        import urllib2
        url = self.arguments[0].strip()
        opener = urllib2.build_opener(urllib2.HTTPCookieProcessor())
        output_html = opener.open(url).read()
        # TODO: strip invalid chars!


