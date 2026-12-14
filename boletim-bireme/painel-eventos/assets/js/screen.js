(function () {
	var root = document.body;
	if (!root || !root.classList.contains("pe-screen")) {
		return;
	}

	var clock = document.querySelector("[data-clock]");
	if (clock) {
		var tz = root.getAttribute("data-tz") || undefined;
		var locale = root.getAttribute("data-locale") || "pt-BR";
		var renderClock = function () {
			try {
				clock.textContent = new Intl.DateTimeFormat(locale, {
					hour: "2-digit",
					minute: "2-digit",
					second: "2-digit",
					hour12: false,
					timeZone: tz
				}).format(new Date());
			} catch (error) {
				clock.textContent = new Date().toLocaleTimeString();
			}
		};
		renderClock();
		window.setInterval(renderClock, 1000);
	}

	var reload = parseInt(root.getAttribute("data-reload") || "0", 10);
	if (reload > 0) {
		window.setTimeout(function attemptReload() {
			if (root.classList.contains("pe-detail-open")) {
				window.setTimeout(attemptReload, 5000);
				return;
			}
			window.location.reload();
		}, reload);
	}

	var rotate = parseInt(root.getAttribute("data-rotate") || "0", 10);
	var next = root.getAttribute("data-next") || "";
	if (rotate > 0 && next) {
		window.setTimeout(function () {
			window.location.assign(next);
		}, rotate);
	}

	if (root.classList.contains("pe-screen-tv")) {
		initTv();
	}
	if (root.classList.contains("pe-screen-totem")) {
		initTotem();
	}

	document.addEventListener("contextmenu", function (event) {
		event.preventDefault();
	});

	function initTv() {
		var list = document.querySelector("[data-list]");
		if (!list || list.children.length < 2) {
			return;
		}
		var interval = parseInt(root.getAttribute("data-interval") || "10000", 10);
		if (!interval || interval < 1000) {
			interval = 10000;
		}
		window.setInterval(function () {
			var current = list.querySelector(".is-active");
			if (!current) {
				return;
			}
			var nextItem = current.nextElementSibling;
			var target = nextItem || list.firstElementChild;
			if (!target || target === current) {
				return;
			}
			current.classList.remove("is-active");
			target.classList.add("is-active");
			if (nextItem) {
				list.appendChild(current);
			}
			var id = target.getAttribute("data-id");
			var slides = document.querySelectorAll("[data-slide]");
			Array.prototype.forEach.call(slides, function (slide) {
				slide.classList.toggle("is-active", slide.getAttribute("data-id") === id);
			});
		}, interval);
	}

	function initTotem() {
		var detail = document.querySelector("[data-detail]");
		var dataNode = document.getElementById("pe-items");
		if (!detail || !dataNode) {
			return;
		}

		var records = [];
		try {
			records = JSON.parse(dataNode.textContent || "[]");
		} catch (error) {
			records = [];
		}
		if (!Array.isArray(records)) {
			records = [];
		}
		var byId = {};
		records.forEach(function (item) {
			byId[String(item.id)] = item;
		});

		var title = detail.querySelector("[data-detail-title]");
		var subtitle = detail.querySelector("[data-detail-subtitle]");
		var image = detail.querySelector("[data-detail-image]");
		var body = detail.querySelector("[data-detail-body]");
		var scroller = detail.querySelector("[data-detail-scroll]");
		var home = detail.querySelector("[data-home]");
		var cards = document.querySelector("[data-cards]");
		var idleMs = parseInt(root.getAttribute("data-idle") || "0", 10);
		var idleTimer = 0;

		function goHome() {
			detail.hidden = true;
			root.classList.remove("pe-detail-open");
			if (cards) {
				cards.scrollTop = 0;
			}
			if (scroller) {
				scroller.scrollTop = 0;
			}
		}

		function openItem(id) {
			var item = byId[String(id)];
			if (!item) {
				return;
			}
			title.textContent = item.title || "";
			subtitle.textContent = item.subtitle || "";
			subtitle.hidden = !item.subtitle;
			body.innerHTML = item.content || "";
			if (item.image) {
				image.src = item.image;
				image.alt = item.title || "";
				image.hidden = false;
			} else {
				image.hidden = true;
				image.removeAttribute("src");
			}
			detail.hidden = false;
			root.classList.add("pe-detail-open");
			if (scroller) {
				scroller.scrollTop = 0;
			}
			if (home) {
				home.focus();
			}
			arm();
		}

		function arm() {
			if (!idleMs) {
				return;
			}
			window.clearTimeout(idleTimer);
			idleTimer = window.setTimeout(goHome, idleMs);
		}

		var buttons = document.querySelectorAll("[data-open]");
		Array.prototype.forEach.call(buttons, function (button) {
			button.addEventListener("click", function () {
				openItem(button.getAttribute("data-open"));
			});
		});

		if (home) {
			home.addEventListener("click", goHome);
		}

		document.addEventListener("keydown", function (event) {
			if (event.key === "Escape") {
				goHome();
			}
		});

		if (idleMs) {
			["pointerdown", "keydown", "wheel", "touchstart"].forEach(function (type) {
				document.addEventListener(type, arm, { passive: true });
			});
			arm();
		}
	}
})();
