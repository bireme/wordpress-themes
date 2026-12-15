(function ($) {
	$(document).on("click", ".pe-media-select", function (event) {
		event.preventDefault();
		var wrap = $(this).closest(".pe-media");
		var frame = wp.media({
			title: "Selecionar imagem",
			button: { text: "Usar esta imagem" },
			library: { type: "image" },
			multiple: false
		});
		frame.on("select", function () {
			var attachment = frame.state().get("selection").first().toJSON();
			var url = attachment.url;
			if (attachment.sizes && attachment.sizes.medium) {
				url = attachment.sizes.medium.url;
			}
			var img = document.createElement("img");
			img.src = url;
			img.alt = "";
			wrap.find(".pe-media-id").val(attachment.id);
			wrap.find(".pe-media-preview").empty().append(img);
			wrap.find(".pe-media-remove").prop("hidden", false);
		});
		frame.open();
	});

	$(document).on("click", ".pe-media-remove", function (event) {
		event.preventDefault();
		var wrap = $(this).closest(".pe-media");
		wrap.find(".pe-media-id").val("");
		wrap.find(".pe-media-preview").empty();
		$(this).prop("hidden", true);
	});
})(jQuery);
