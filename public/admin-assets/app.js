const openDialog = (id) => document.getElementById(id)?.showModal();
document.querySelectorAll("[data-open]").forEach((button) => {
    button.addEventListener("click", () => openDialog(button.dataset.open));
});
document.querySelectorAll("[data-close]").forEach((button) => {
    button.addEventListener("click", () => button.closest("dialog").close());
});
document.querySelector("dialog[data-show]")?.showModal();
document.querySelectorAll("form[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});
document
    .getElementById("toggle")
    ?.addEventListener("click", () => document.body.classList.add("menu-open"));
document
    .getElementById("overlay")
    ?.addEventListener("click", () =>
        document.body.classList.remove("menu-open"),
    );
document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") document.body.classList.remove("menu-open");
});
document.getElementById("copy")?.addEventListener("click", async (event) => {
    const field = document.getElementById("link");
    field.select();
    try {
        await navigator.clipboard.writeText(field.value);
        event.target.textContent = "Copied";
    } catch {
        event.target.textContent = "Select and copy";
    }
});
const updated = document.querySelector("footer time");
if (updated)
    setInterval(() => {
        const minutes = Math.floor(
            (Date.now() - Date.parse(updated.dateTime)) / 60000,
        );
        if (minutes > 0)
            updated.textContent =
                minutes + (minutes === 1 ? " minute ago" : " minutes ago");
    }, 30000);
