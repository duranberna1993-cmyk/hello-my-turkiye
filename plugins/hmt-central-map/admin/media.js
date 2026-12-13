jQuery(function ($) {
    let mediaFrame;

    $(document).on("click", "#hmt-remove-photo", function (event) {
        event.preventDefault();

        $("#hmt-image-id").val("0");
        $("#hmt-image-preview").removeAttr("src").hide();
    });

    $(document).on("click", "#hmt-select-photo", function (event) {
        event.preventDefault();

        if (!mediaFrame) {
            mediaFrame = wp.media({
                title: "Sehir fotografini sec",
                button: {text: "Fotografi kullan"},
                library: {type: "image"},
                multiple: false
            });

            mediaFrame.on("select", function () {
                const photo = mediaFrame.state()
                    .get("selection").first().toJSON();

                $("#hmt-image-id").val(photo.id);
                $("#hmt-image-preview").attr("src", photo.url).show();
            });
        }

        mediaFrame.open();
    });
});
