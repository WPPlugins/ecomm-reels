jQuery(function ($) {
  $(document).on(
    "click",
    ".ecomm-reels-dismiss-btn, #ecomm-reels-rate-us-notice .notice-dismiss",
    function () {
      $.post(
        EcommReelsRateUs.ajax_url,
        {
          action: "ecomm-reels_notice_dismiss",
          nonce: EcommReelsRateUs.nonce,
        },
        function () {
          $("#ecomm-reels-rate-us-notice").fadeOut();
        },
      );
    },
  );

  $(document).on("click", ".ecomm-reels-never-show", function () {
    $.post(
      EcommReelsRateUs.ajax_url,
      {
        action: "ecomm-reels_never_show_notice",
        nonce: EcommReelsRateUs.nonce,
      },
      function () {
        $("#ecomm-reels-rate-us-notice").fadeOut();
      },
    );
  });
});
