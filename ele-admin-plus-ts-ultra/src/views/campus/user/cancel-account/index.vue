<template>
  <ele-page>
    <ele-card v-loading="loading" class="cancel-card">
      <template #header>
        <div class="card-title">
          <span class="title-bar"></span>
          <span>账号注销</span>
        </div>
      </template>

      <!-- 功能未开启 -->
      <div v-if="status && Number(status.enable) !== 1" class="state-box">
        <el-result icon="warning" title="注销功能未开启">
          <template #sub-title>
            站点尚未开启账号注销功能，如需注销请联系管理员处理。
          </template>
        </el-result>
      </div>

      <!-- 冷静期中 -->
      <div
        v-else-if="status && Number(status.is_cancelling) === 1"
        class="state-box"
      >
        <el-result icon="warning" title="账号已处于注销冷静期">
          <template #sub-title>
            注销申请已提交，账号将于 {{ status.expire_time || '-' }} 正式注销
            <span v-if="status.remain_days != null"
              >（剩余约 {{ status.remain_days }} 天）</span
            >。冷静期内重新登录本账号即可自动撤销此次注销申请。
          </template>
          <template #extra>
            <el-alert
              type="info"
              :closable="false"
              show-icon
              title="如需撤销注销，只需重新登录本账号即可"
            />
          </template>
        </el-result>
      </div>

      <!-- 流程式表单 -->
      <template v-else-if="status">
        <ele-steps
          :active="active"
          finish-status="success"
          :items="stepItems"
          align-center
          class="cancel-steps"
        />

        <div class="step-body">
          <!-- 步骤一：阅读须知 -->
          <div v-show="active === 0" class="step-panel">
            <el-alert
              title="注销前请务必确认"
              :description="
                Number(status.cooling_enable) === 1
                  ? `提交注销后账号将进入 ${status.cooling_days ?? '-'} 天冷静期，冷静期内登录可自动撤销；冷静期结束后账号及关联数据将被删除且无法恢复。`
                  : '提交注销后账号将立即注销，账号及关联数据将被删除且无法恢复，请谨慎操作。'
              "
              type="error"
              show-icon
              :closable="false"
            />
            <div class="notice-list">
              <div class="notice-item">
                <el-icon color="#f56c6c"><Warning /></el-icon>
                <span
                  >账号注销后，您的成绩、课表、宿舍绑定等个人数据将被永久删除</span
                >
              </div>
              <div class="notice-item">
                <el-icon color="#e6a23c"><InfoFilled /></el-icon>
                <span>注销操作不可撤销，请确认不再需要使用本账号</span>
              </div>
              <div
                v-if="Number(status.cooling_enable) === 1"
                class="notice-item"
              >
                <el-icon color="#409eff"><Timer /></el-icon>
                <span>冷静期内重新登录即可撤销注销，逾期将正式注销</span>
              </div>
            </div>
            <div class="step-actions">
              <el-button
                type="primary"
                :icon="ArrowRight"
                class="ele-btn-icon"
                @click="active = 1"
              >
                我已了解，下一步
              </el-button>
            </div>
          </div>

          <!-- 步骤二：身份验证 -->
          <div v-show="active === 1" class="step-panel">
            <el-form
              ref="verifyFormRef"
              :model="verifyForm"
              :rules="verifyRules"
              :label-position="mobile ? 'top' : 'right'"
              :label-width="mobile ? void 0 : '120px'"
              @submit.prevent=""
            >
              <el-form-item
                v-if="needEmailCode"
                label="邮箱验证码"
                prop="emailCode"
              >
                <div class="code-row">
                  <el-input
                    v-model="verifyForm.emailCode"
                    clearable
                    placeholder="请输入邮件验证码"
                    :prefix-icon="Message"
                  />
                  <el-button
                    type="primary"
                    plain
                    :loading="sending"
                    :disabled="countdown > 0"
                    @click="handleSendCode"
                  >
                    {{ countdown > 0 ? `${countdown}s 后重发` : '发送验证码' }}
                  </el-button>
                </div>
                <div class="field-tip"
                  >验证码 10 分钟内有效，请勿泄露给他人</div
                >
              </el-form-item>
              <el-form-item
                v-if="needPassword"
                label="登录密码"
                prop="password"
              >
                <el-input
                  v-model="verifyForm.password"
                  type="password"
                  show-password
                  clearable
                  placeholder="请输入登录密码"
                  :prefix-icon="Lock"
                />
              </el-form-item>
              <el-form-item label="图片验证码" prop="captcha">
                <div class="code-row">
                  <el-input
                    v-model="verifyForm.captcha"
                    clearable
                    placeholder="请输入图片验证码"
                    :prefix-icon="Key"
                  />
                  <img
                    :src="captchaUrl"
                    class="captcha-img"
                    alt="验证码"
                    @click="refreshCaptcha"
                  />
                </div>
                <div class="field-tip">点击图片可刷新验证码</div>
              </el-form-item>
            </el-form>

            <el-alert
              v-if="verified"
              type="success"
              :closable="false"
              show-icon
              title="身份核验已通过，30 分钟内有效，可进行下一步"
              class="verify-alert"
            />

            <div class="step-actions">
              <el-button :icon="ArrowLeft" @click="active = 0"
                >上一步</el-button
              >
              <el-button
                v-if="!verified"
                type="primary"
                :icon="CircleCheck"
                class="ele-btn-icon"
                :loading="verifying"
                @click="handleVerify"
              >
                验证身份
              </el-button>
              <el-button
                v-else
                type="primary"
                :icon="ArrowRight"
                class="ele-btn-icon"
                @click="active = 2"
              >
                下一步
              </el-button>
            </div>
          </div>

          <!-- 步骤三：确认注销 -->
          <div v-show="active === 2" class="step-panel">
            <el-form
              ref="cancelFormRef"
              :model="cancelForm"
              :rules="cancelRules"
              :label-position="mobile ? 'top' : 'right'"
              :label-width="mobile ? void 0 : '120px'"
              @submit.prevent=""
            >
              <el-form-item label="确认注销" prop="agree">
                <el-checkbox
                  v-model="cancelForm.agree"
                  :true-label="1"
                  :false-label="0"
                >
                  我已阅读并同意《用户注销服务协议》，理解注销后用户数据无法找回
                </el-checkbox>
              </el-form-item>
              <el-form-item label="确认短语" prop="confirmText">
                <el-input
                  v-model="cancelForm.confirmText"
                  clearable
                  :placeholder="`请输入：${CONFIRM_TEXT}`"
                />
                <div class="field-tip">
                  请输入指定短语以确认注销，复制粘贴无效
                </div>
              </el-form-item>
            </el-form>

            <el-alert
              type="warning"
              :closable="false"
              show-icon
              title="此操作将注销您的账号，请再次确认"
              class="verify-alert"
            />

            <div class="step-actions">
              <el-button :icon="ArrowLeft" @click="active = 1"
                >上一步</el-button
              >
              <el-button
                type="danger"
                :icon="Delete"
                class="ele-btn-icon"
                :loading="cancelling"
                @click="handleCancel"
              >
                确认注销账号
              </el-button>
            </div>
          </div>
        </div>
      </template>
    </ele-card>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue';
  import { useRouter } from 'vue-router';
  import type { FormInstance, FormRules } from 'element-plus';
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import {
    ArrowRight,
    ArrowLeft,
    CircleCheck,
    Lock,
    Key,
    Message,
    Warning,
    InfoFilled,
    Timer,
    Delete
  } from '@element-plus/icons-vue';
  import { useMobile } from '@/utils/use-mobile';
  import {
    getCancellationStatus,
    sendCancelCode,
    verifyCancelIdentity,
    cancelAccount
  } from '@/api/campus/user-center';

  const router = useRouter();
  const { mobile } = useMobile();
  const CONFIRM_TEXT = '我已确认注销后用户数据无法找回并确认注销';

  const loading = ref(false);
  const sending = ref(false);
  const verifying = ref(false);
  const cancelling = ref(false);
  const status = ref<any>(null);
  const verified = ref(false);
  const active = ref(0);
  const countdown = ref(0);
  let timer: any = null;

  const verifyFormRef = ref<FormInstance | null>(null);
  const cancelFormRef = ref<FormInstance | null>(null);

  const verifyForm = reactive({
    password: '',
    emailCode: '',
    captcha: ''
  });
  const cancelForm = reactive({
    agree: 0,
    confirmText: ''
  });

  const verifyMode = computed(() =>
    String(status.value?.verify_mode ?? 'password')
  );
  const needPassword = computed(() => verifyMode.value.includes('password'));
  const needEmailCode = computed(() => verifyMode.value.includes('email'));

  const stepItems = computed(() => [
    {
      title: '阅读须知',
      description: '了解注销影响'
    },
    {
      title: '身份验证',
      description: '验证本人操作'
    },
    {
      title: '确认注销',
      description: '提交注销申请'
    }
  ]);

  const verifyRules = computed<FormRules>(() => {
    const rules: FormRules = {
      captcha: [
        { required: true, message: '请输入图片验证码', trigger: 'blur' }
      ]
    };
    if (needPassword.value) {
      rules.password = [
        { required: true, message: '请输入登录密码', trigger: 'blur' }
      ];
    }
    if (needEmailCode.value) {
      rules.emailCode = [
        { required: true, message: '请输入邮箱验证码', trigger: 'blur' }
      ];
    }
    return rules;
  });

  const cancelRules: FormRules = {
    agree: [
      {
        validator: (_rule: any, value: number, callback: any) => {
          if (Number(value) !== 1) {
            callback(new Error('请先阅读并同意注销服务协议'));
          } else {
            callback();
          }
        },
        trigger: 'change'
      }
    ],
    confirmText: [
      { required: true, message: '请输入确认短语', trigger: 'blur' },
      {
        validator: (_rule: any, value: string, callback: any) => {
          if (value?.trim() !== CONFIRM_TEXT) {
            callback(new Error('确认短语不正确'));
          } else {
            callback();
          }
        },
        trigger: 'blur'
      }
    ]
  };

  const captchaUrl = ref('/php/server-submit/captcha.php');

  function refreshCaptcha() {
    captchaUrl.value = `/php/server-submit/captcha.php?t=${Date.now()}`;
  }

  function startCountdown() {
    countdown.value = 60;
    if (timer) clearInterval(timer);
    timer = setInterval(() => {
      countdown.value -= 1;
      if (countdown.value <= 0) {
        if (timer) clearInterval(timer);
        timer = null;
      }
    }, 1000);
  }

  async function loadStatus() {
    loading.value = true;
    try {
      status.value = await getCancellationStatus();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      loading.value = false;
    }
  }

  async function handleSendCode() {
    sending.value = true;
    try {
      await sendCancelCode();
      EleMessage.success({ message: '验证码已发送至您的邮箱', plain: true });
      startCountdown();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      sending.value = false;
    }
  }

  async function handleVerify() {
    const valid = await verifyFormRef.value?.validate?.().catch(() => false);
    if (!valid) return;
    verifying.value = true;
    try {
      await verifyCancelIdentity({
        password: verifyForm.password,
        email_code: verifyForm.emailCode,
        captcha: verifyForm.captcha
      });
      verified.value = true;
      EleMessage.success({ message: '身份核验通过', plain: true });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
      verifyForm.captcha = '';
      refreshCaptcha();
    } finally {
      verifying.value = false;
    }
  }

  async function handleCancel() {
    if (!verified.value) {
      EleMessage.error({ message: '请先完成身份核验', plain: true });
      active.value = 1;
      return;
    }
    const valid = await cancelFormRef.value?.validate?.().catch(() => false);
    if (!valid) return;
    try {
      await ElMessageBox.confirm(
        '注销后用户数据无法找回，确定要继续注销账号吗？',
        '二次确认',
        {
          type: 'warning',
          confirmButtonText: '确定注销',
          cancelButtonText: '取消'
        }
      );
    } catch {
      return;
    }
    cancelling.value = true;
    try {
      const res: any = await cancelAccount({
        agree: 1,
        confirm_text: cancelForm.confirmText.trim()
      });
      if (res?.immediate) {
        EleMessage.success({ message: '账号已注销', plain: true });
        router.replace('/user/login');
        return;
      }
      EleMessage.success({
        message: res?.message || res?.msg || '注销申请已提交',
        plain: true
      });
      loadStatus();
    } catch (e: any) {
      const msg = String(e.message || '');
      if (msg.includes('超时')) {
        verified.value = false;
        active.value = 1;
      }
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      cancelling.value = false;
    }
  }

  onMounted(loadStatus);
  onBeforeUnmount(() => {
    if (timer) clearInterval(timer);
  });
</script>

<style lang="scss" scoped>
  .cancel-card {
    :deep(.el-card__body) {
      padding-top: 8px;
    }
  }

  .card-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 15px;
    font-weight: 600;
  }

  .title-bar {
    display: inline-block;
    width: 3px;
    height: 15px;
    border-radius: 2px;
    background: linear-gradient(180deg, #409eff, #36cfc9);
  }

  .state-box {
    max-width: 720px;
    margin: 0 auto;
    padding: 24px 0;
  }

  .cancel-steps {
    margin: 12px 0 28px;
    padding: 12px 0;
    background: var(--el-fill-color-lighter);
    border-radius: 10px;
  }

  .step-body {
    max-width: 720px;
    margin: 0 auto;
  }

  .step-panel {
    animation: fade-in 0.25s ease;
  }

  @keyframes fade-in {
    from {
      opacity: 0;
      transform: translateY(6px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .notice-list {
    margin-top: 18px;
    padding: 16px 18px;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 10px;
    background: var(--el-bg-color);
  }

  .notice-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 8px 0;
    font-size: 14px;
    line-height: 1.6;
    color: var(--el-text-color-regular);

    &:not(:last-child) {
      border-bottom: 1px dashed var(--el-border-color-lighter);
    }
  }

  .code-row {
    display: flex;
    gap: 10px;
    align-items: center;
    width: 100%;

    .el-input {
      flex: 1;
    }
  }

  .captcha-img {
    width: 100px;
    height: 40px;
    cursor: pointer;
    border: 1px solid var(--el-border-color);
    border-radius: 6px;
    background: #fff;
    flex-shrink: 0;
  }

  .field-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-top: 6px;
    line-height: 1.5;
  }

  .verify-alert {
    margin-top: 16px;
  }

  .step-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 24px;
    padding-top: 18px;
    border-top: 1px solid var(--el-border-color-lighter);
  }
</style>
