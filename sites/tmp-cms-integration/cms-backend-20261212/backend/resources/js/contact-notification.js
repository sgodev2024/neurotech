if (window.Echo) {
window.Echo.channel("contacts")
    .subscribed(() => {
        console.log("Subscribed contacts");
    })
    .error((err) => {
        console.error(err);
    })
    .listen(".contact.created", (e) => {
        const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
        e = {...e, name:escapeHtml(e.name), email:escapeHtml(e.email), subject:escapeHtml(e.subject), created_at:escapeHtml(e.created_at), id:encodeURIComponent(e.id)};
        const $badge = $("#contact-count");
        $badge.removeClass("d-none");
        $badge.text(Number($badge.text()) + 1);
        
        const html = `
                        <a href="/admin/contacts/${e.id}">
                <div class="notif-content">

                    <span class="subject">
            ${e.name}
                    </span>

                    <span class="block">
            ${e.email}
                    </span>

                    <span class="block">
            ${e.subject}
                    </span>

                    <span class="time">
            ${e.created_at}
                    </span>

                </div>
            </a>
`;
        $("#contact-list").prepend(html);
        
        $.notify({
            icon: "fa fa-check",
            title: "Liên hệ mới",
            message: e.name + " vừa gửi liên hệ."
        },{
            type: "secondary",
            placement:{
                from:"top",
                align:"right"
            },
            time:3000
        });

        
    });
}
