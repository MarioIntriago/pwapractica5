document.addEventListener("DOMContentLoaded", function () {
    const formulariosEliminar = document.querySelectorAll(".form-eliminar");

    formulariosEliminar.forEach(function (formulario) {
        formulario.addEventListener("submit", function (event) {
            const confirmar = confirm("¿Seguro que deseas eliminar este registro?");
            if (!confirmar) {
                event.preventDefault();
            }
        });
    });
});
