jQuery(document).ready(function ($) {

    function getCookie(name) {
        let value = `; ${document.cookie}`;
        let parts = value.split(`; ${name}=`);
        if (parts.length === 2) return parts.pop().split(";").shift();
    }

    function setCookie(name, value, days = 365) {
        let expires = "";
        let date = new Date();
        date.setTime(date.getTime() + days*24*60*60*1000);
        expires = "; expires=" + date.toUTCString();
        document.cookie = name + "=" + value + expires + "; path=/";
    }

    const postID = $(".erbk-btn").first().data("post");
    let savedReaction = getCookie("erbk_reaction_" + postID);

    // Highlight saved emoji
    if (savedReaction) {
        $(".erbk-btn[data-emoji='" + savedReaction + "']").addClass("erbk-selected");
    }

    // Allow user to always change reaction
    $(".erbk-btn").click(function () {

        let newEmoji = $(this).data("emoji");
        let oldEmoji = savedReaction ?? "";

        $.post(ERBK_AJAX.ajax_url, {
            action: "erbk_add_reaction",
            emoji: newEmoji,
            old_emoji: oldEmoji,
            post_id: postID
        }, function (response) {

            // Update counts for ALL emojis
            $.each(response, function (emoji, count) {
                $(".erbk-btn[data-emoji='" + emoji + "'] .count").text(count);
            });

            // Update cookie
            setCookie("erbk_reaction_" + postID, newEmoji);
            savedReaction = newEmoji;

            // Update UI
            $(".erbk-btn").removeClass("erbk-selected");
            $(".erbk-btn[data-emoji='" + newEmoji + "']").addClass("erbk-selected");
        });

    });
});
