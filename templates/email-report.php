<table
  role="presentation"
  width="100%"
  cellspacing="0"
  cellpadding="0"
  border="0"
  style="background: #f3f4f6">
  <tbody>
    <tr>
      <td class="outer" align="center" style="padding: 16px 16px 32px">
        <table
          role="presentation"
          class="main"
          width="600"
          cellspacing="0"
          cellpadding="0"
          style="width: 600px; max-width: 600px">
          <tbody>
            <tr>
              <td class="pad" style="padding: 16px 32px 24px;background: #ffffff; border-radius: 24px 24px 0 0;">
                <table width="100%" role="presentation">
                  <tbody>
                    <tr>
                      <td>
                        <table
                          role="presentation"
                          cellspacing="0"
                          cellpadding="0">
                          <tbody>
                            <tr>
                              <td valign="middle" style="padding-right: 16px">
                                <a
                                  href="https://digital.enosta.com/"
                                  target="_blank"
                                  style="text-decoration: none"><img
                                    src="<?php echo esc_url(EST_PLUGIN_URL . 'assets/images/logo-black.png'); ?>"
                                    alt="enosta"
                                    width="100"
                                    height="22"
                                    style="display:block;width:100px;height:22px;border:0;font-family:font-family:'Bricolage Grotesque',Arial,Helvetica,sans-serif;font-size:20px;font-weight:800;color:#1E1C1C;" /></a>
                              </td>
                              <td valign="middle" style="padding-top: 4px">
                                <a
                                  href="https://digital.enosta.com/"
                                  target="_blank"
                                  style="
                                    text-decoration: none;
                                    font-family:Bricolage Grotesque, Arial, Helvetica, sans-serif;
                                    font-size: 20px;
                                    line-height: 1.2;
                                    font-weight: 500;
                                    color: #0e41ff;
                                    white-space: nowrap;
                                    font-variation-settings: opsz 14;
                                    font-feature-settings: salt 1;
                                  ">Digital Studio</a>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                      <td
                        class="small-header"
                        align="right"
                        style="
                          font-family: Inter, Arial, Helvetica, sans-serif;
                          font-size: 14px;
                          line-height: 20px;
                          color: #475569;
                        ">
                        Website maintenance
                      </td>
                    </tr>
                  </tbody>
                </table>
              </td>
            </tr>
            <tr>
              <td
                bgcolor="#EFF4FF"
                style="background: #eff4ff;">
                <table
                  role="presentation"
                  width="100%"
                  cellspacing="0"
                  cellpadding="0">
                  <tbody>
                    <tr>
                      <td class="pad" style="padding: 32px">
                        <div
                          class="hd"
                          style="
                            font-family:
                              Bricolage Grotesque, Arial, Helvetica,
                              sans-serif;
                            font-size: 30px;
                            line-height: 36px;
                            font-weight: 500;
                            color: #0f172a;
                            white-space: nowrap;
                            margin: 0px 0 16px;
                          ">
                          <span style="color: #0e41ff">Your website.</span>
                          Well looked after.
                        </div>
                        <table
                          role="presentation"
                          width="100%"
                          cellspacing="0"
                          cellpadding="0">
                          <tbody>
                            <tr>
                              <td
                                class="hero-col"
                                valign="middle"
                                style="padding-right: 24px">
                                <div
                                  style="
                                    font-family:
                                      Inter, Arial, Helvetica, sans-serif;
                                    font-size: 18px;
                                    line-height: 28px;
                                    color: #475569;
                                  ">
                                  From weekly checks to monthly improvements,
                                  here's what we&nbsp;took&nbsp;care&nbsp;of.
                                </div>
                              </td>
                              <td
                                class="hero-col"
                                valign="middle"
                                align="right"
                                width="240"
                                style="width: 240px">
                                <img
                                  src="<?php echo esc_url(EST_PLUGIN_URL . 'assets/images/banner.jpg'); ?>"
                                  alt="Website maintenance completed"
                                  width="240"
                                  style="
                                    display: block;
                                    width: 240px;
                                    height: auto;
                                    border: 0;
                                    border-radius: 24px;
                                  " />
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </td>
            </tr>
            <tr>
              <td
                bgcolor="#FFFFFF"
                style="background: #ffffff;">
                <table
                  role="presentation"
                  width="100%"
                  cellspacing="0"
                  cellpadding="0">
                  <tbody>
                    <tr>
                      <td class="pad" style="padding: 32px 32px 0">
                        <div
                          style="
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 16px;
                            line-height: 24px;
                            font-weight: 600;
                            color: #0f172a;
                          ">
                          Hi <?php echo $options['client'] ?>,
                        </div>
                        <div
                          style="
                            margin-top: 8px;
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 16px;
                            line-height: 24px;
                            color: #475569;
                          ">
                          As part of your website maintenance package with
                          Enosta, we've completed the scheduled maintenance for
                          <b style="color: #0f172a; font-weight: 600"><?php echo get_bloginfo('name'); ?></b>
                          in
                          <b style="color: #0f172a; font-weight: 600"><?php echo current_time('F Y'); ?></b>. Here's your monthly report at a glance.
                        </div>
                        <div
                          style="
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 14px;
                            line-height: 20px;
                            color: #475569;
                            margin-top: 16px;
                          ">
                          Website:
                          <a
                            href="<?php echo home_url('/') ?>"
                            style="color: #0e41ff; text-decoration: none"><?php echo home_url('/') ?></a>
                          &nbsp;·&nbsp; Maintenance date: <?php echo current_time('d F Y'); ?>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <td class="pad" style="padding: 48px 32px 0">
                        <div style="margin: 0 0 12px">
                          <span
                            style="
                              display: inline-block;
                              background: #e8eeff;
                              color: #0e41ff;
                              border-radius: 9999px;
                              padding: 4px 12px;
                              letter-spacing: 0.2px;
                              font-family: Inter, Arial, Helvetica, sans-serif;
                              font-size: 12px;
                              line-height: 16px;
                              font-weight: 500;
                            ">Maintenance</span>
                        </div>
                        <div
                          class="hd"
                          style="
                            font-family:
                              Bricolage Grotesque, Arial, Helvetica,
                              sans-serif;
                            font-size: 30px;
                            line-height: 36px;
                            font-weight: 500;
                            color: #0f172a;
                            white-space: nowrap;
                            margin: 0px 0 24px;
                          ">
                          <?php echo count($tasks) ?> tasks,
                          <span style="color: #0e41ff">all done.</span>
                        </div>
                        <table
                          role="presentation"
                          width="100%"
                          cellspacing="0"
                          cellpadding="0"
                          style="border-top: 1px solid #e2e8f0">
                          <tbody>
                            <?php if (!empty($tasks)) {
                              foreach ($tasks as $task) {
                            ?>
                                <tr>
                                  <td
                                    valign="middle"
                                    width="44"
                                    style="
                                  padding: 12px 0;
                                  border-bottom: 1px solid #e2e8f0;
                                ">
                                    <table
                                      role="presentation"
                                      cellspacing="0"
                                      cellpadding="0">
                                      <tbody>
                                        <tr>
                                          <td
                                            align="center"
                                            valign="middle"
                                            width="28"
                                            height="28"
                                            bgcolor="#F1F5F9"
                                            style="
                                          width: 28px;
                                          height: 28px;
                                          background: #f1f5f9;
                                          border-radius: 14px;
                                          color: #0f172a;
                                          font-size: 14px;
                                          line-height: 28px;
                                          font-weight: 700;
                                        ">
                                            ✓
                                          </td>
                                        </tr>
                                      </tbody>
                                    </table>
                                  </td>
                                  <td
                                    valign="middle"
                                    style="
                                  padding: 12px 0;
                                  border-bottom: 1px solid #e2e8f0;
                                  font-family:
                                    Inter, Arial, Helvetica, sans-serif;
                                  font-size: 16px;
                                  line-height: 24px;
                                  color: #0f172a;
                                ">
                                    <?php echo $task; ?>
                                  </td>
                                </tr>
                            <?php }
                            }
                            ?>

                          </tbody>
                        </table>
                      </td>
                    </tr>
                    <tr>
                      <td class="pad" style="padding: 32px 32px 0">
                        <table
                          width="100%"
                          role="presentation"
                          cellspacing="0"
                          cellpadding="0"
                          bgcolor="#DDE9FD"
                          style="
                            background: #dde9fd;
                            background-image: linear-gradient(
                              135deg,
                              #c9eeff 0%,
                              #dce7ff 55%,
                              #f4f8ff 100%
                            );
                            border-radius: 24px;
                          ">
                          <tbody>
                            <tr>
                              <td style="padding: 24px">
                                <div
                                  style="
                                    font-family:
                                      Inter, Arial, Helvetica, sans-serif;
                                    font-size: 16px;
                                    line-height: 24px;
                                    font-weight: 600;
                                    color: #0f172a;
                                  ">
                                  Next steps
                                </div>
                                <div
                                  style="
                                    font-family:
                                      Inter, Arial, Helvetica, sans-serif;
                                    font-size: 16px;
                                    line-height: 24px;
                                    color: #475569;
                                    margin-top: 4px;
                                  ">
                                  No action is required from your side. We will
                                  continue routine monitoring and maintenance
                                  next month.
                                </div>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                    </tr>
                    <tr>
                      <td style="padding-top: 48px">
                        <table
                          role="presentation"
                          width="100%"
                          cellspacing="0"
                          cellpadding="0">
                          <tbody>
                            <tr>
                              <td
                                style="
                                  border-top: 1px solid #e2e8f0;
                                  font-size: 0;
                                  line-height: 0;
                                  height: 0;
                                ">
                                &nbsp;
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                    </tr>
                    <tr>
                      <td class="pad" style="padding: 48px 32px 0">
                        <div style="margin: 0 0 12px">
                          <span
                            style="
                              display: inline-block;
                              background: #e8eeff;
                              color: #0e41ff;
                              border-radius: 9999px;
                              padding: 4px 12px;
                              letter-spacing: 0.2px;
                              font-family: Inter, Arial, Helvetica, sans-serif;
                              font-size: 12px;
                              line-height: 16px;
                              font-weight: 500;
                            ">Beyond maintenance</span>
                        </div>
                        <div
                          class="hd"
                          style="
                            font-family:
                              Bricolage Grotesque, Arial, Helvetica,
                              sans-serif;
                            font-size: 30px;
                            line-height: 36px;
                            font-weight: 500;
                            color: #0f172a;
                            white-space: nowrap;
                            margin: 0px 0 16px;
                          ">
                          More ways we can help your
                          <span style="color: #0e41ff">website.</span>
                        </div>
                        <div
                          style="
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 18px;
                            line-height: 28px;
                            color: #475569;
                            margin-bottom: 32px;
                          ">
                          A well maintained website is a solid base. When you
                          are ready to build on it, our Digital Studio team can
                          support the next step.
                        </div>
                        <table
                          role="presentation"
                          width="100%"
                          cellspacing="0"
                          cellpadding="0">
                          <tbody>
                            <tr>
                              <td style="padding: 0 0 16px">
                                <table
                                  role="presentation"
                                  width="100%"
                                  cellspacing="0"
                                  cellpadding="0"
                                  style="
                                    border: 1px solid #e2e8f0;
                                    border-radius: 24px;
                                  ">
                                  <tbody>
                                    <tr>
                                      <td
                                        valign="middle"
                                        width="96"
                                        style="
                                          padding: 16px 0 16px 16px;
                                          width: 96px;
                                        ">
                                        <table
                                          role="presentation"
                                          cellspacing="0"
                                          cellpadding="0">
                                          <tbody>
                                            <tr>
                                              <td
                                                align="center"
                                                valign="middle"
                                                width="96"
                                                height="96"
                                                bgcolor="#F1F5F9"
                                                style="
                                                  width: 96px;
                                                  height: 96px;
                                                  background: #f1f5f9;
                                                  border-radius: 16px;
                                                ">
                                                <img
                                                  src="<?php echo esc_url(EST_PLUGIN_URL . 'assets/images/design.png'); ?>"
                                                  alt=""
                                                  width="72"
                                                  height="72"
                                                  style="
                                                    display: block;
                                                    width: 72px;
                                                    height: 72px;
                                                    border: 0;
                                                    margin: 0 auto;
                                                  " />
                                              </td>
                                            </tr>
                                          </tbody>
                                        </table>
                                      </td>
                                      <td
                                        valign="middle"
                                        style="padding: 16px 24px 16px 16px">
                                        <div
                                          style="
                                            font-family:
                                              Bricolage Grotesque,
                                              Arial, Helvetica, sans-serif;
                                            font-size: 20px;
                                            line-height: 22px;
                                            font-weight: 500;
                                            color: #0f172a;
                                          ">
                                          Design
                                        </div>
                                        <div
                                          style="
                                            font-family:
                                              Inter, Arial, Helvetica,
                                              sans-serif;
                                            font-size: 14px;
                                            line-height: 21px;
                                            font-weight: 300;
                                            color: #475569;
                                            margin-top: 8px;
                                          ">
                                          Branding and graphic design that keeps
                                          your website, social and print
                                          consistent.
                                        </div>
                                        <div
                                          style="
                                            font-family:
                                              Inter, Arial, Helvetica,
                                              sans-serif;
                                            font-size: 14px;
                                            line-height: 20px;
                                            font-weight: 500;
                                            margin-top: 12px;
                                          ">
                                          <a
                                            href="https://digital.enosta.com/services/design/"
                                            style="
                                              color: #0e41ff;
                                              text-decoration: none;
                                            ">Explore Design →</a>
                                        </div>
                                      </td>
                                    </tr>
                                  </tbody>
                                </table>
                              </td>
                            </tr>
                            <tr>
                              <td style="padding: 0 0 16px">
                                <table
                                  role="presentation"
                                  width="100%"
                                  cellspacing="0"
                                  cellpadding="0"
                                  style="
                                    border: 1px solid #e2e8f0;
                                    border-radius: 24px;
                                  ">
                                  <tbody>
                                    <tr>
                                      <td
                                        valign="middle"
                                        width="96"
                                        style="
                                          padding: 16px 0 16px 16px;
                                          width: 96px;
                                        ">
                                        <table
                                          role="presentation"
                                          cellspacing="0"
                                          cellpadding="0">
                                          <tbody>
                                            <tr>
                                              <td
                                                align="center"
                                                valign="middle"
                                                width="96"
                                                height="96"
                                                bgcolor="#F1F5F9"
                                                style="
                                                  width: 96px;
                                                  height: 96px;
                                                  background: #f1f5f9;
                                                  border-radius: 16px;
                                                ">
                                                <img
                                                  src="<?php echo esc_url(EST_PLUGIN_URL . 'assets/images/website.png'); ?>"
                                                  alt=""
                                                  width="72"
                                                  height="72"
                                                  style="
                                                    display: block;
                                                    width: 72px;
                                                    height: 72px;
                                                    border: 0;
                                                    margin: 0 auto;
                                                  " />
                                              </td>
                                            </tr>
                                          </tbody>
                                        </table>
                                      </td>
                                      <td
                                        valign="middle"
                                        style="padding: 16px 24px 16px 16px">
                                        <div
                                          style="
                                            font-family:
                                              Bricolage Grotesque,
                                              Arial, Helvetica, sans-serif;
                                            font-size: 20px;
                                            line-height: 22px;
                                            font-weight: 500;
                                            color: #0f172a;
                                          ">
                                          Websites
                                        </div>
                                        <div
                                          style="
                                            font-family:
                                              Inter, Arial, Helvetica,
                                              sans-serif;
                                            font-size: 14px;
                                            line-height: 21px;
                                            font-weight: 300;
                                            color: #475569;
                                            margin-top: 8px;
                                          ">
                                          New pages, a redesign or a full
                                          rebuild when your business outgrows
                                          the current site.
                                        </div>
                                        <div
                                          style="
                                            font-family:
                                              Inter, Arial, Helvetica,
                                              sans-serif;
                                            font-size: 14px;
                                            line-height: 20px;
                                            font-weight: 500;
                                            margin-top: 12px;
                                          ">
                                          <a
                                            href="https://digital.enosta.com/services/websites/"
                                            style="
                                              color: #0e41ff;
                                              text-decoration: none;
                                            ">Explore Websites →</a>
                                        </div>
                                      </td>
                                    </tr>
                                  </tbody>
                                </table>
                              </td>
                            </tr>
                            <tr>
                              <td style="padding: 0 0 16px">
                                <table
                                  role="presentation"
                                  width="100%"
                                  cellspacing="0"
                                  cellpadding="0"
                                  style="
                                    border: 1px solid #e2e8f0;
                                    border-radius: 24px;
                                  ">
                                  <tbody>
                                    <tr>
                                      <td
                                        valign="middle"
                                        width="96"
                                        style="
                                          padding: 16px 0 16px 16px;
                                          width: 96px;
                                        ">
                                        <table
                                          role="presentation"
                                          cellspacing="0"
                                          cellpadding="0">
                                          <tbody>
                                            <tr>
                                              <td
                                                align="center"
                                                valign="middle"
                                                width="96"
                                                height="96"
                                                bgcolor="#F1F5F9"
                                                style="
                                                  width: 96px;
                                                  height: 96px;
                                                  background: #f1f5f9;
                                                  border-radius: 16px;
                                                ">
                                                <img
                                                  src="<?php echo esc_url(EST_PLUGIN_URL . 'assets/images/mkt.png'); ?>"
                                                  alt=""
                                                  width="72"
                                                  height="72"
                                                  style="
                                                    display: block;
                                                    width: 72px;
                                                    height: 72px;
                                                    border: 0;
                                                    margin: 0 auto;
                                                  " />
                                              </td>
                                            </tr>
                                          </tbody>
                                        </table>
                                      </td>
                                      <td
                                        valign="middle"
                                        style="padding: 16px 24px 16px 16px">
                                        <div
                                          style="
                                            font-family:
                                              Bricolage Grotesque,
                                              Arial, Helvetica, sans-serif;
                                            font-size: 20px;
                                            line-height: 22px;
                                            font-weight: 500;
                                            color: #0f172a;
                                          ">
                                          Marketing &amp; Creative
                                        </div>
                                        <div
                                          style="
                                            font-family:
                                              Inter, Arial, Helvetica,
                                              sans-serif;
                                            font-size: 14px;
                                            line-height: 21px;
                                            font-weight: 300;
                                            color: #475569;
                                            margin-top: 8px;
                                          ">
                                          SEO, social media and campaigns that
                                          bring the right visitors to your
                                          website.
                                        </div>
                                        <div
                                          style="
                                            font-family:
                                              Inter, Arial, Helvetica,
                                              sans-serif;
                                            font-size: 14px;
                                            line-height: 20px;
                                            font-weight: 500;
                                            margin-top: 12px;
                                          ">
                                          <a
                                            href="https://digital.enosta.com/services/marketing-creative/"
                                            style="
                                              color: #0e41ff;
                                              text-decoration: none;
                                            ">Explore Marketing &amp; Creative
                                            →</a>
                                        </div>
                                      </td>
                                    </tr>
                                  </tbody>
                                </table>
                              </td>
                            </tr>
                            <tr>
                              <td style="padding: 8px 0 0">
                                <table
                                  role="presentation"
                                  width="100%"
                                  cellspacing="0"
                                  cellpadding="0"
                                  bgcolor="#DDE9FD"
                                  style="
                                    background: #dde9fd;
                                    background-image: linear-gradient(
                                      135deg,
                                      #c9eeff 0%,
                                      #dce7ff 55%,
                                      #f4f8ff 100%
                                    );
                                    border-radius: 24px;
                                  ">
                                  <tbody>
                                    <tr>
                                      <td
                                        valign="middle"
                                        style="padding: 16px 24px">
                                        <div
                                          style="
                                            font-family:
                                              Bricolage Grotesque,
                                              Arial, Helvetica, sans-serif;
                                            font-size: 20px;
                                            line-height: 22px;
                                            font-weight: 500;
                                            color: #0f172a;
                                          ">
                                          Free Digital Presence Audit
                                        </div>
                                        <div
                                          style="
                                            font-family:
                                              Inter, Arial, Helvetica,
                                              sans-serif;
                                            font-size: 14px;
                                            line-height: 21px;
                                            font-weight: 300;
                                            color: #475569;
                                            margin-top: 4px;
                                            margin-bottom: 16px;
                                          ">
                                          Not sure where to focus next? Ask for
                                          a free audit of your online presence.
                                        </div>
                                        <table
                                          role="presentation"
                                          cellspacing="0"
                                          cellpadding="0">
                                          <tbody>
                                            <tr>
                                              <td
                                                bgcolor="#000000"
                                                style="
                                                  background: #000000;
                                                  border-radius: 9999px;
                                                ">
                                                <a
                                                  href="https://digital.enosta.com/free-audit-inquiry/"
                                                  target="_blank"
                                                  style="
                                                    display: inline-block;
                                                    padding: 0 16px;
                                                    height: 36px;
                                                    line-height: 36px;
                                                    font-family:
                                                      Bricolage Grotesque,
                                                      Arial, Helvetica,
                                                      sans-serif;
                                                    font-size: 14px;
                                                    font-weight: 500;
                                                    color: #ffffff;
                                                    text-decoration: none;
                                                    white-space: nowrap;
                                                  ">Request a free audit</a>
                                              </td>
                                            </tr>
                                          </tbody>
                                        </table>
                                      </td>
                                      <td
                                        class="audit-vis"
                                        valign="middle"
                                        align="right"
                                        width="110"
                                        style="
                                          padding: 8px 16px 8px 0;
                                          width: 110px;
                                        ">
                                        <img
                                          src=""
                                          alt=""
                                          width="110"
                                          style="
                                            display: block;
                                            width: 110px;
                                            height: auto;
                                            border: 0;
                                          " />
                                      </td>
                                    </tr>
                                  </tbody>
                                </table>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                    </tr>
                    <tr>
                      <td class="pad" style="padding: 48px 32px 0">
                        <div
                          style="
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 16px;
                            line-height: 24px;
                            color: #475569;
                          ">
                          We'll continue regular health checks, security
                          monitoring and basic CMS support as part of your
                          maintenance package, with server-level support where
                          hosting is managed by Enosta.
                        </div>
                        <div
                          style="
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 16px;
                            line-height: 24px;
                            color: #475569;
                            margin-top: 16px;
                          ">
                          If you have any questions, or would like to talk about
                          any of the above, simply reply to this email.
                        </div>
                        <div
                          style="
                            margin-top: 24px;
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 16px;
                            line-height: 24px;
                            color: #475569;
                          ">
                          Best regards,
                        </div>
                        <div
                          style="
                            margin-top: 4px;
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 16px;
                            line-height: 24px;
                            color: #0f172a;
                            font-weight: 600;
                          ">
                          Website Care Team
                        </div>
                        <div
                          style="
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 14px;
                            color: #475569;
                            line-height: 20px;
                          ">
                          Enosta Digital Studio
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </td>
            </tr>
            <tr>
              <td class="pad" style=" padding: 32px 32px 32px;
                      background: #ffffff;
                      border-radius: 0 0 24px 24px;">
                <table
                  role="presentation"
                  width="100%"
                  cellspacing="0"
                  cellpadding="0"
                  style="border-top: 1px solid #d8dce3">
                  <tbody>
                    <tr>
                      <td
                        class="footer-col"
                        valign="top"
                        style="padding: 24px 0 0">
                        <table
                          role="presentation"
                          cellspacing="0"
                          cellpadding="0">
                          <tbody>
                            <tr>
                              <td valign="middle" style="padding-right: 16px">
                                <a
                                  href="https://digital.enosta.com/"
                                  target="_blank"
                                  style="text-decoration: none">
                                  <img
                                    src="<?php echo esc_url(EST_PLUGIN_URL . 'assets/images/logo-black.png'); ?>"
                                    alt="enosta"
                                    width="80"
                                    height="18"
                                    style="display:block;width:80px;height:18px;border:0;font-family:font-family:'Bricolage Grotesque',Arial,Helvetica,sans-serif;font-size:16px;font-weight:800; color:#1E1C1C;" />
                                </a>
                              </td>
                              <td valign="middle" style="padding-top: 4px">
                                <a
                                  href="https://digital.enosta.com/"
                                  target="_blank"
                                  style="
                                    text-decoration: none;
                                    font-family: Bricolage Grotesque, Arial,
                                      Helvetica, sans-serif;
                                    font-size: 16px;
                                    line-height: 1.2;
                                    font-weight: 500;
                                    color: #0e41ff;
                                    white-space: nowrap;
                                    font-variation-settings: opsz 14;
                                    font-feature-settings: salt 1;
                                  ">Digital Studio</a>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                        <div
                          style="
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 12px;
                            line-height: 16px;
                            color: #475569;
                            margin-top: 12px;
                          ">
                          Da Nang · Melbourne
                        </div>
                      </td>
                      <td
                        class="footer-col"
                        valign="top"
                        align="right"
                        style="padding: 24px 0 0">
                        <div
                          style="
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 14px;
                            line-height: 24px;
                            white-space: nowrap;
                            color: #cbd5e1;
                          ">
                          <a
                            href="https://digital.enosta.com/"
                            style="color: #0e41ff; text-decoration: none">Website</a>&nbsp;&nbsp;|&nbsp;&nbsp;<a
                            href="https://www.linkedin.com/company/enosta-digital-studio/"
                            style="color: #0e41ff; text-decoration: none">LinkedIn</a>&nbsp;&nbsp;|&nbsp;&nbsp;<a
                            href="https://web.facebook.com/enosta.digital.studio/"
                            style="color: #0e41ff; text-decoration: none">Facebook</a>
                        </div>
                        <div
                          style="
                            font-family: Inter, Arial, Helvetica, sans-serif;
                            font-size: 14px;
                            line-height: 24px;
                            white-space: nowrap;
                            color: #cbd5e1;
                          ">
                          <a
                            href="https://www.instagram.com/enosta_digitalstudio/"
                            style="color: #0e41ff; text-decoration: none">Instagram</a>&nbsp;&nbsp;|&nbsp;&nbsp;<a
                            href="https://www.behance.net/enosta"
                            style="color: #0e41ff; text-decoration: none">Behance</a>&nbsp;&nbsp;|&nbsp;&nbsp;<a
                            href="https://dribbble.com/Enosta"
                            style="color: #0e41ff; text-decoration: none">Dribbble</a>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </td>
            </tr>
          </tbody>
        </table>
      </td>
    </tr>
  </tbody>
</table>