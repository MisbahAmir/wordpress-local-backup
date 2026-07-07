(function (t) {
    function redirect_to_non_cached_page() {
        var redirect_url = new URL(window.location.href);
        redirect_url.searchParams.set('nocache', new Date().valueOf() + Math.floor(Math.random() * 1e9));
        window.location.replace(redirect_url.href);
    }
    t(document).ready(function () {
        t("[id^=countdowns]").each(function (key, value) {
            var date_time = t(value).attr('data-meeting-time');
            var type_id = bbb_pro.room_id;
            
            if (date_time && date_time != "Invalid Date") {
                // Countdown always uses WordPress site timezone (from the date string)
                // The date string includes timezone info, so JavaScript parses it correctly
                t('#countdowns-' + type_id).downCount({
                    date: date_time,
                    type_id: type_id
                }, function () {
                    setTimeout(function () {
                        redirect_to_non_cached_page();
                    });
                });
            }
        });
    });
    t.fn.downCount = function (e, a) {
        var n = t.extend({
            date: null,
            type_id: null
        }, e);
        n.date || t.error("Date is not defined."), Date.parse(n.date) || t.error("Incorrect date format, it should look like this, 12/24/2012 12:00:00.");

        var r = setInterval(function () {
            // Parse the meeting date (includes WordPress site timezone info from PHP, e.g., "2025-11-22T18:15:00+04:00")
            // JavaScript automatically parses this correctly - it represents the exact moment in time in UTC
            var meetingDate = new Date(n.date);
            
            // Get current time - JavaScript Date objects are always UTC internally
            var currentTime = new Date();
            
            // Direct comparison: both are UTC timestamps, so this works correctly
            // The meeting date was parsed from a timezone-aware string (WordPress site timezone), so it's already correct
            // Current time is also UTC internally, so the difference is accurate
            // All users will see the same countdown regardless of their browser timezone
            var e = meetingDate.getTime() - currentTime.getTime();

            if (e < 0) return clearInterval(r), void (a && "function" == typeof a && a());
            var o = Math.floor(e / 864e5),
                s = Math.floor(e % 864e5 / 36e5),
                d = Math.floor(e % 36e5 / 6e4),
                l = Math.floor(e % 6e4 / 1e3),
                f = 1 === (o = String(o).length >= 2 ? o : "0" + o) ? t(".days_ref").attr("data-translate-single") : "01" == o || "00" == o ? t(".days_ref").attr("data-translate-single") : t(".days_ref").attr("data-translate-plural"),
                i = 1 === (s = String(s).length >= 2 ? s : "0" + s) ? t(".hours_ref").attr("data-translate-single") : "01" == s || "00" == s ? t(".hours_ref").attr("data-translate-single") : t(".hours_ref").attr("data-translate-plural"),
                u = 1 === (d = String(d).length >= 2 ? d : "0" + d) ? t(".minutes_ref").attr("data-translate-single") : "01" == d || "00" == d ? t(".minutes_ref").attr("data-translate-single") : t(".minutes_ref").attr("data-translate-plural"),
                c = 1 === (l = String(l).length >= 2 ? l : "0" + l) ? t(".seconds_ref").attr("data-translate-single") : "01" == l || "00" == l ? t(".seconds_ref").attr("data-translate-single") : t(".seconds_ref").attr("data-translate-plural");
            t("#countdowns-" + n.type_id).find(".days").text(o), t("#countdowns-" + n.type_id).find(".hours").text(s), t("#countdowns-" + n.type_id).find(".minutes").text(d), t("#countdowns-" + n.type_id).find(".seconds").text(l), t("#countdowns-" + n.type_id).find(".days_ref").text(f), t("#countdowns-" + n.type_id).find(".hours_ref").text(i), t("#countdowns-" + n.type_id).find(".minutes_ref").text(u), t("#countdowns-" + n.type_id).find(".seconds_ref").text(c)
        }, 1e3)
    }
})(jQuery);